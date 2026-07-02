<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed Sources (Tables & Views)
    |--------------------------------------------------------------------------
    | فقط همین جداول/ویوها برای کاربران قابل دسترس است.
    | هر آیتم شامل: نام واقعی در دیتابیس، برچسب نمایشی، و ستون‌های مجاز
    */
    'sources' => [

        'players' => [
            'label'   => 'بازیکنان',
            'type'    => 'table',
            'columns' => [
                'assign_date'        => ['label' => 'تاریخ تخصیص',         'type' => 'date'],
                'assigner_user_id'   => ['label' => 'شناسه تخصیص‌دهنده',   'type' => 'number'],
                'birth_date'         => ['label' => 'تاریخ تولد',          'type' => 'date'],
                'class'              => ['label' => 'کلاس',                'type' => 'string'],
                'created_at'         => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'deleted_at'         => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'first_name'         => ['label' => 'نام',                 'type' => 'string'],
                'id'                 => ['label' => 'شناسه',               'type' => 'number'],
                'is_merged'          => ['label' => 'ادغام شده',           'type' => 'boolean'],
                'last_name'          => ['label' => 'نام خانوادگی',       'type' => 'string'],
                'locked_in_tunnel'   => ['label' => 'قفل در تونل',         'type' => 'boolean'],
                'position_id'        => ['label' => 'شناسه موقعیت',        'type' => 'number'],
                'sex'                => ['label' => 'جنسیت',               'type' => 'string'],
                'show_in_tunnel'     => ['label' => 'نمایش در تونل',       'type' => 'boolean'],
                'sr_account_user_id' => ['label' => 'شناسه کاربر حساب SR', 'type' => 'number'],
                'tunnel_id'          => ['label' => 'شناسه تونل',          'type' => 'string'],
                'tunnel_org_id'      => ['label' => 'شناسه سازمان تونل',   'type' => 'number'],
                'updated_at'         => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
                'user_name'          => ['label' => 'نام کاربری',          'type' => 'string'],
            ],
        ],

        'teams' => [
            'label'   => 'تیم ها',
            'type'    => 'table',
            'columns' => [
                'abbr'            => ['label' => 'مخفف',               'type' => 'string'],
                'age_group_id'    => ['label' => 'شناسه گروه سنی',     'type' => 'number'],
                'created_at'      => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'deleted_at'      => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'id'              => ['label' => 'شناسه',               'type' => 'number'],
                'label'           => ['label' => 'برچسب',               'type' => 'string'],
                'name'            => ['label' => 'نام',                 'type' => 'string'],
                'organization_id' => ['label' => 'شناسه سازمان',        'type' => 'number'],
                'sex'             => ['label' => 'جنسیت',               'type' => 'string'],
                'sport_id'        => ['label' => 'شناسه ورزش',          'type' => 'number'],
                'temp'            => ['label' => 'موقت',                'type' => 'boolean'],
                'tunnel'          => ['label' => 'تونل',                'type' => 'boolean'],
                'updated_at'      => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
                'user_name'       => ['label' => 'نام کاربری',          'type' => 'string'],
            ],
        ],

        'highlights' => [
            'label'   => 'هایتلایت ها',
            'type'    => 'table',
            'columns' => [
                'comment'           => ['label' => 'توضیح',               'type' => 'string'],
                'created_at'        => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'created_by_id'     => ['label' => 'ایجاد شده توسط',      'type' => 'number'],
                'deleted_at'        => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'event_section_id'  => ['label' => 'شناسه بخش رویداد',    'type' => 'number'],
                'exact_from_time'   => ['label' => 'زمان دقیق شروع',      'type' => 'time'],
                'exact_until_time'  => ['label' => 'زمان دقیق پایان',     'type' => 'time'],
                'from_time'         => ['label' => 'زمان شروع',           'type' => 'time'],
                'id'                => ['label' => 'شناسه',               'type' => 'number'],
                'show_from_time'    => ['label' => 'نمایش از زمان',       'type' => 'time'],
                'show_until_time'   => ['label' => 'نمایش تا زمان',       'type' => 'time'],
                'star'              => ['label' => 'امتیاز',              'type' => 'number'],
                'status'            => ['label' => 'وضعیت',               'type' => 'string'],
                'until_time'        => ['label' => 'زمان پایان',          'type' => 'time'],
                'updated_at'        => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
                'video_problem'     => ['label' => 'مشکل ویدیو',          'type' => 'boolean'],
            ],
        ],

        'highlight_details' => [
            'label'   => 'جزئیات هایلایت ها',
            'type'    => 'table',
            'columns' => [
                'comment'        => ['label' => 'توضیح',               'type' => 'string'],
                'count'          => ['label' => 'تعداد',               'type' => 'number'],
                'created_at'     => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'deleted_at'     => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'exact_moment'   => ['label' => 'لحظه دقیق',           'type' => 'time'],
                'highlight_id'   => ['label' => 'شناسه هایلایت',       'type' => 'number'],
                'id'             => ['label' => 'شناسه',               'type' => 'number'],
                'player_id'      => ['label' => 'شناسه بازیکن',        'type' => 'number'],
                'tag_id'         => ['label' => 'شناسه تگ',            'type' => 'number'],
                'tag_player_count'=> ['label' => 'تعداد بازیکن تگ',    'type' => 'number'],
                'team_id'        => ['label' => 'شناسه تیم',           'type' => 'number'],
                'updated_at'     => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
            ],
        ],

        'export_test_data' => [
            'label'   => 'دیتای تست',
            'type'    => 'table',
            'columns' => [
                'id' => ['label' => 'شناسه',               'type' => 'number'],
                'name' => ['label' => 'نام',               'type' => 'string'],
                'email' => ['label' => 'ایمیل',               'type' => 'string'],
                'description' => ['label' => 'توضیحات',               'type' => 'string'],
                'payload' => ['label' => 'پیلود',               'type' => 'string'],
                'created_at' => ['label' => 'تاریخ ساخت',               'type' => 'datetime'],
            ]
        ],

//        'events' => [
//            'label'   => 'مسابقات',
//            'type'    => 'table',
//            'columns' => [
//                'ad_id'                     => ['label' => 'شناسه آگهی',                'type' => 'number'],
//                'author'                    => ['label' => 'نویسنده',                   'type' => 'number'],
//                'away_team_color'           => ['label' => 'رنگ تیم مهمان',             'type' => 'string'],
//                'away_team_id'              => ['label' => 'شناسه تیم مهمان',           'type' => 'number'],
//                'class'                     => ['label' => 'کلاس',                      'type' => 'string'],
//                'competition_type_id'       => ['label' => 'شناسه نوع رقابت',           'type' => 'number'],
//                'created_at'                => ['label' => 'تاریخ ایجاد',               'type' => 'datetime'],
//                'date'                      => ['label' => 'تاریخ',                     'type' => 'date'],
//                'deleted_at'                => ['label' => 'تاریخ حذف',                 'type' => 'datetime'],
//                'description'               => ['label' => 'توضیحات',                   'type' => 'string'],
//                'end_time'                  => ['label' => 'زمان پایان',                'type' => 'time'],
//                'event_type_id'             => ['label' => 'شناسه نوع رویداد',          'type' => 'number'],
//                'finished'                  => ['label' => 'تمام شده',                  'type' => 'boolean'],
//                'has_audio'                 => ['label' => 'دارای صدا',                 'type' => 'boolean'],
//                'home_team_color'           => ['label' => 'رنگ تیم میزبان',            'type' => 'string'],
//                'home_team_id'              => ['label' => 'شناسه تیم میزبان',          'type' => 'number'],
//                'id'                        => ['label' => 'شناسه',                     'type' => 'number'],
//                'is_sellable'               => ['label' => 'قابل فروش',                 'type' => 'boolean'],
//                'is_without_result'         => ['label' => 'بدون نتیجه',                'type' => 'boolean'],
//                'manual_away_goals'         => ['label' => 'گل دستی مهمان',             'type' => 'number'],
//                'manual_away_penalty'       => ['label' => 'پنالتی دستی مهمان',         'type' => 'number'],
//                'manual_home_goals'         => ['label' => 'گل دستی میزبان',            'type' => 'number'],
//                'manual_home_penalty'       => ['label' => 'پنالتی دستی میزبان',        'type' => 'number'],
//                'match_format_problem'      => ['label' => 'مشکل فرمت مسابقه',           'type' => 'boolean'],
//                'operator_id'               => ['label' => 'شناسه اپراتور',             'type' => 'number'],
//                'power_bi_show'             => ['label' => 'نمایش در Power BI',         'type' => 'boolean'],
//                'provider_sr_account_user_id'=> ['label' => 'شناسه ارائه‌دهنده',         'type' => 'number'],
//                'right_owner_sr_account_user_id' => ['label' => 'شناسه صاحب حق',        'type' => 'number'],
//                'sport_id'                  => ['label' => 'شناسه ورزش',                'type' => 'number'],
//                'start_time'                => ['label' => 'زمان شروع',                 'type' => 'time'],
//                'status'                    => ['label' => 'وضعیت',                     'type' => 'string'],
//                'title'                     => ['label' => 'عنوان',                     'type' => 'string'],
//                'tunnel_request_id'         => ['label' => 'شناسه درخواست تونل',        'type' => 'number'],
//                'tunnel_status'             => ['label' => 'وضعیت تونل',                'type' => 'string'],
//                'updated_at'                => ['label' => 'تاریخ بروزرسانی',           'type' => 'datetime'],
//            ],
//        ],
//
//        'event_sections' => [
//            'label'   => 'بخش های مسابقات',
//            'type'    => 'table',
//            'columns' => [
//                'created_at'                 => ['label' => 'تاریخ ایجاد',            'type' => 'datetime'],
//                'deleted_at'                 => ['label' => 'تاریخ حذف',              'type' => 'datetime'],
//                'end_time'                   => ['label' => 'زمان پایان',             'type' => 'time'],
//                'event_id'                   => ['label' => 'شناسه رویداد',           'type' => 'number'],
//                'gif_url'                    => ['label' => 'آدرس گیف',               'type' => 'string'],
//                'id'                         => ['label' => 'شناسه',                  'type' => 'number'],
//                'psd'                        => ['label' => 'فایل PSD',               'type' => 'string'],
//                'recording_duration_problem' => ['label' => 'مشکل مدت ضبط',           'type' => 'boolean'],
//                'sd'                         => ['label' => 'کیفیت SD',               'type' => 'string'],
//                'section_type_id'            => ['label' => 'شناسه نوع بخش',          'type' => 'number'],
//                'set'                        => ['label' => 'ست',                     'type' => 'string'],
//                'sst'                        => ['label' => 'SST',                    'type' => 'string'],
//                'start_time'                 => ['label' => 'زمان شروع',              'type' => 'time'],
//                'updated_at'                 => ['label' => 'تاریخ بروزرسانی',        'type' => 'datetime'],
//                'video_url'                  => ['label' => 'آدرس ویدیو',             'type' => 'string'],
//                'watermark_config'           => ['label' => 'تنظیمات واترمارک',      'type' => 'string'],
//                'watermark_position'         => ['label' => 'موقعیت واترمارک',       'type' => 'string'],
//            ],
//        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Join Constraints
    |--------------------------------------------------------------------------
    */
    'max_joins'        => 3,
    'max_conditions'   => 10,
    'max_result_rows'   => 100,
    'limitation_time_for_export'   => 60, // The user have to wait the time to export file the same query again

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
            '='        => 'برابر است با',
            '!='       => 'برابر نیست با',
            'LIKE'     => 'شامل می‌شود',
            'NOT LIKE' => 'شامل نمی‌شود',
            'IN'       => 'در لیست',
        ],
        'number' => [
            '='        => 'برابر است با',
            '!='       => 'برابر نیست با',
            '>'        => 'بزرگتر از',
            '>='       => 'بزرگتر یا مساوی',
            '<'        => 'کوچکتر از',
            '<='       => 'کوچکتر یا مساوی',
            'BETWEEN'  => 'بین دو مقدار',
            'IN'       => 'در لیست',
        ],
        'date' => [
            '='        => 'برابر است با',
            '>'        => 'بعد از',
            '>='       => 'از تاریخ',
            '<'        => 'قبل از',
            '<='       => 'تا تاریخ',
            'BETWEEN'  => 'بازه تاریخی',
        ],
        'datetime' => [
            '='        => 'برابر است با',
            '>'        => 'بعد از',
            '>='       => 'از تاریخ',
            '<'        => 'قبل از',
            '<='       => 'تا تاریخ',
            'BETWEEN'  => 'بازه تاریخی',
        ],
        'boolean' => [
            '='        => 'برابر است با',
        ],
    ],

];
