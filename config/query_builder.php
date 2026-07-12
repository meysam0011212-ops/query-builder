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

        'vw_highlights_detailed' => [
            'label'   => 'جزئیات هایلایت',
            'type'    => 'view',
            'columns' => [
                'highlight_detail_id' => ['label' => 'شناسه جزئیات هایلایت',   'type' => 'number'],
                'highlight_id'        => ['label' => 'شناسه هایلایت',          'type' => 'number'],
                'event_id'            => ['label' => 'شناسه رویداد',           'type' => 'number'],
                'event_name'          => ['label' => 'نام رویداد',             'type' => 'string'],
                'event_class'         => ['label' => 'کلاس رویداد',            'type' => 'string'],
                'event_type_id'       => ['label' => 'شناسه نوع رویداد',       'type' => 'number'],
                'event_type_name'     => ['label' => 'نام نوع رویداد',         'type' => 'string'],
                'event_date'          => ['label' => 'تاریخ رویداد',           'type' => 'string'],
                'home_team_id'        => ['label' => 'شناسه تیم میزبان',       'type' => 'number'],
                'home_team_name'      => ['label' => 'نام تیم میزبان',         'type' => 'string'],
                'away_team_id'        => ['label' => 'شناسه تیم مهمان',        'type' => 'number'],
                'away_team_name'      => ['label' => 'نام تیم مهمان',          'type' => 'string'],
                'exact_from_time'     => ['label' => 'زمان دقیق شروع',         'type' => 'string'],
                'exact_until_time'    => ['label' => 'زمان دقیق پایان',        'type' => 'string'],
                'from_time'           => ['label' => 'زمان شروع',              'type' => 'time'],
                'until_time'          => ['label' => 'زمان پایان',             'type' => 'time'],
                'show_from_time'      => ['label' => 'نمایش از زمان',          'type' => 'string'],
                'show_until_time'     => ['label' => 'نمایش تا زمان',          'type' => 'string'],
                'team_id'             => ['label' => 'شناسه تیم',              'type' => 'number'],
                'team_name'           => ['label' => 'نام تیم',                'type' => 'string'],
                'organization_id'     => ['label' => 'شناسه سازمان',           'type' => 'number'],
                'organization_logo'   => ['label' => 'لوگوی سازمان',           'type' => 'string'],
                'player_id'           => ['label' => 'شناسه بازیکن',           'type' => 'number'],
                'first_name'          => ['label' => 'نام',                    'type' => 'string'],
                'last_name'           => ['label' => 'نام خانوادگی',          'type' => 'string'],
                'player_full_name'    => ['label' => 'نام کامل بازیکن',        'type' => 'string'],
                'tag_id'              => ['label' => 'شناسه تگ',               'type' => 'number'],
                'main_tag_name'       => ['label' => 'نام تگ اصلی',            'type' => 'string'],
                'subtags_list'        => ['label' => 'لیست زیرتگ‌ها',          'type' => 'string'],
                'detail_comment'      => ['label' => 'توضیح جزئیات',          'type' => 'string'],
                'highlight_comment'   => ['label' => 'توضیح هایلایت',         'type' => 'string'],
                'download_url'        => ['label' => 'آدرس دانلود',            'type' => 'string'],
            ],
        ],

        'vw_event_report' => [
            'label'   => 'گزارش بازی',
            'type'    => 'view',
            'columns' => [
                'event_id'                  => ['label' => 'شناسه رویداد',              'type' => 'number'],
                'event_name'                => ['label' => 'نام رویداد',                'type' => 'string'],
                'event_date'                => ['label' => 'تاریخ رویداد',              'type' => 'string'],
                'event_type_id'             => ['label' => 'شناسه نوع رویداد',          'type' => 'number'],
                'event_type_name'           => ['label' => 'نام نوع رویداد',            'type' => 'string'],
                'class'                     => ['label' => 'کلاس',                       'type' => 'string'],
                'home_team_id'              => ['label' => 'شناسه تیم میزبان',          'type' => 'number'],
                'home_team_name'            => ['label' => 'نام تیم میزبان',            'type' => 'string'],
                'away_team_id'              => ['label' => 'شناسه تیم مهمان',           'type' => 'number'],
                'away_team_name'            => ['label' => 'نام تیم مهمان',             'type' => 'string'],
                'first_half_duration'       => ['label' => 'مدت زمان نیمه اول',         'type' => 'string'],
                'first_half_real_duration'  => ['label' => 'مدت واقعی نیمه اول',        'type' => 'time'],
                'second_half_duration'      => ['label' => 'مدت زمان نیمه دوم',         'type' => 'string'],
                'second_half_real_duration' => ['label' => 'مدت واقعی نیمه دوم',        'type' => 'time'],
                'extra1_duration'           => ['label' => 'مدت زمان وقت اضافه اول',    'type' => 'string'],
                'extra1_real_duration'      => ['label' => 'مدت واقعی وقت اضافه اول',   'type' => 'time'],
                'extra2_duration'           => ['label' => 'مدت زمان وقت اضافه دوم',    'type' => 'string'],
                'extra2_real_duration'      => ['label' => 'مدت واقعی وقت اضافه دوم',   'type' => 'time'],
                'third_duration'            => ['label' => 'مدت زمان وقت سوم',          'type' => 'string'],
                'third_real_duration'       => ['label' => 'مدت واقعی وقت سوم',         'type' => 'time'],
                'duration'                  => ['label' => 'مدت کل',                     'type' => 'number'],
                'real_duration'             => ['label' => 'مدت واقعی',                  'type' => 'time'],
                'competition_id'            => ['label' => 'شناسه رقابت',               'type' => 'number'],
                'competition_name'          => ['label' => 'نام رقابت',                 'type' => 'string'],
            ],
        ],

        'players' => [
            'label'   => 'بازیکنان',
            'type'    => 'table',
            'columns' => [
                'assign_date'        => ['label' => 'تاریخ تخصیص',         'type' => 'date'],
                'assigner_user_id'   => ['label' => 'آیدی تخصیص‌دهنده',   'type' => 'number'],
                'birth_date'         => ['label' => 'تاریخ تولد',          'type' => 'date'],
                'class'              => ['label' => 'کلاس',                'type' => 'string'],
                'created_at'         => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'deleted_at'         => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'first_name'         => ['label' => 'نام',                 'type' => 'string'],
                'id'                 => ['label' => 'آیدی',               'type' => 'number'],
                'is_merged'          => ['label' => 'ادغام شده',           'type' => 'boolean'],
                'last_name'          => ['label' => 'نام خانوادگی',       'type' => 'string'],
                'locked_in_tunnel'   => ['label' => 'قفل در تونل',         'type' => 'boolean'],
                'position_id'        => ['label' => 'آیدی موقعیت',        'type' => 'number'],
                'sex'                => ['label' => 'جنسیت',               'type' => 'string'],
                'show_in_tunnel'     => ['label' => 'نمایش در تونل',       'type' => 'boolean'],
                'sr_account_user_id' => ['label' => 'آیدی کاربر حساب SR', 'type' => 'number'],
                'tunnel_id'          => ['label' => 'آیدی تونل',          'type' => 'string'],
                'tunnel_org_id'      => ['label' => 'آیدی سازمان تونل',   'type' => 'number'],
                'updated_at'         => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
                'user_name'          => ['label' => 'نام کاربری',          'type' => 'string'],
                'password'          => ['label' => 'پسورد',          'type' => 'string'],
            ],
        ],

        'teams' => [
            'label'   => 'تیم ها',
            'type'    => 'table',
            'columns' => [
                'abbr'            => ['label' => 'مخفف',               'type' => 'string'],
                'age_group_id'    => ['label' => 'آیدی گروه سنی',     'type' => 'number'],
                'created_at'      => ['label' => 'تاریخ ایجاد',         'type' => 'datetime'],
                'deleted_at'      => ['label' => 'تاریخ حذف',           'type' => 'datetime'],
                'id'              => ['label' => 'آیدی',               'type' => 'number'],
                'label'           => ['label' => 'برچسب',               'type' => 'string'],
                'name'            => ['label' => 'نام',                 'type' => 'string'],
                'organization_id' => ['label' => 'آیدی سازمان',        'type' => 'number'],
                'sex'             => ['label' => 'جنسیت',               'type' => 'string'],
                'sport_id'        => ['label' => 'آیدی ورزش',          'type' => 'number'],
                'temp'            => ['label' => 'موقت',                'type' => 'boolean'],
                'tunnel'          => ['label' => 'تونل',                'type' => 'boolean'],
                'updated_at'      => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
                'user_name'       => ['label' => 'نام کاربری',          'type' => 'string'],
            ],
        ],

        'player_team' => [
            'label'   => 'بازیکن-تیم',
            'type'    => 'table',
            'columns' => [
                'id'          => ['label' => 'آیدی',           'type' => 'number'],
                'is_active'   => ['label' => 'فعال',            'type' => 'boolean'],
                'is_merged'   => ['label' => 'ادغام شده',       'type' => 'boolean'],
                'number'      => ['label' => 'شماره',           'type' => 'number'],
                'player_id'   => ['label' => 'آیدی بازیکن',    'type' => 'number'],
                'position_id' => ['label' => 'آیدی موقعیت',    'type' => 'number'],
                'team_id'     => ['label' => 'آیدی تیم',       'type' => 'number'],
            ],
        ],

        'positions' => [
            'label'   => 'موقعیتها',
            'type'    => 'table',
            'columns' => [
                'abbr'        => ['label' => 'مخفف',             'type' => 'string'],
                'created_at'  => ['label' => 'تاریخ ایجاد',      'type' => 'datetime'],
                'id'          => ['label' => 'آیدی',            'type' => 'number'],
                'name'        => ['label' => 'نام',              'type' => 'string'],
                'parent_name' => ['label' => 'نام والد',         'type' => 'string'],
                'sport_id'    => ['label' => 'آیدی ورزش',       'type' => 'number'],
                'updated_at'  => ['label' => 'تاریخ بروزرسانی',  'type' => 'datetime'],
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
                'event_section_id'  => ['label' => 'آیدی بخش رویداد',    'type' => 'number'],
                'exact_from_time'   => ['label' => 'زمان دقیق شروع',      'type' => 'time'],
                'exact_until_time'  => ['label' => 'زمان دقیق پایان',     'type' => 'time'],
                'from_time'         => ['label' => 'زمان شروع',           'type' => 'time'],
                'id'                => ['label' => 'آیدی',               'type' => 'number'],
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
                'highlight_id'   => ['label' => 'آیدی هایلایت',       'type' => 'number'],
                'id'             => ['label' => 'آیدی',               'type' => 'number'],
                'player_id'      => ['label' => 'آیدی بازیکن',        'type' => 'number'],
                'tag_id'         => ['label' => 'آیدی تگ',            'type' => 'number'],
                'tag_player_count'=> ['label' => 'تعداد بازیکن تگ',    'type' => 'number'],
                'team_id'        => ['label' => 'آیدی تیم',           'type' => 'number'],
                'updated_at'     => ['label' => 'تاریخ بروزرسانی',     'type' => 'datetime'],
            ],
        ],

//        'export_test_data' => [
//            'label'   => 'دیتای تست',
//            'type'    => 'table',
//            'columns' => [
//                'id' => ['label' => 'آیدی',               'type' => 'number'],
//                'name' => ['label' => 'نام',               'type' => 'string'],
//                'email' => ['label' => 'ایمیل',               'type' => 'string'],
//                'description' => ['label' => 'توضیحات',               'type' => 'string'],
//                'payload' => ['label' => 'پیلود',               'type' => 'string'],
//                'created_at' => ['label' => 'تاریخ ساخت',               'type' => 'datetime'],
//            ]
//        ],

//        'events' => [
//            'label'   => 'مسابقات',
//            'type'    => 'table',
//            'columns' => [
//                'ad_id'                     => ['label' => 'آیدی آگهی',                'type' => 'number'],
//                'author'                    => ['label' => 'نویسنده',                   'type' => 'number'],
//                'away_team_color'           => ['label' => 'رنگ تیم مهمان',             'type' => 'string'],
//                'away_team_id'              => ['label' => 'آیدی تیم مهمان',           'type' => 'number'],
//                'class'                     => ['label' => 'کلاس',                      'type' => 'string'],
//                'competition_type_id'       => ['label' => 'آیدی نوع رقابت',           'type' => 'number'],
//                'created_at'                => ['label' => 'تاریخ ایجاد',               'type' => 'datetime'],
//                'date'                      => ['label' => 'تاریخ',                     'type' => 'date'],
//                'deleted_at'                => ['label' => 'تاریخ حذف',                 'type' => 'datetime'],
//                'description'               => ['label' => 'توضیحات',                   'type' => 'string'],
//                'end_time'                  => ['label' => 'زمان پایان',                'type' => 'time'],
//                'event_type_id'             => ['label' => 'آیدی نوع رویداد',          'type' => 'number'],
//                'finished'                  => ['label' => 'تمام شده',                  'type' => 'boolean'],
//                'has_audio'                 => ['label' => 'دارای صدا',                 'type' => 'boolean'],
//                'home_team_color'           => ['label' => 'رنگ تیم میزبان',            'type' => 'string'],
//                'home_team_id'              => ['label' => 'آیدی تیم میزبان',          'type' => 'number'],
//                'id'                        => ['label' => 'آیدی',                     'type' => 'number'],
//                'is_sellable'               => ['label' => 'قابل فروش',                 'type' => 'boolean'],
//                'is_without_result'         => ['label' => 'بدون نتیجه',                'type' => 'boolean'],
//                'manual_away_goals'         => ['label' => 'گل دستی مهمان',             'type' => 'number'],
//                'manual_away_penalty'       => ['label' => 'پنالتی دستی مهمان',         'type' => 'number'],
//                'manual_home_goals'         => ['label' => 'گل دستی میزبان',            'type' => 'number'],
//                'manual_home_penalty'       => ['label' => 'پنالتی دستی میزبان',        'type' => 'number'],
//                'match_format_problem'      => ['label' => 'مشکل فرمت مسابقه',           'type' => 'boolean'],
//                'operator_id'               => ['label' => 'آیدی اپراتور',             'type' => 'number'],
//                'power_bi_show'             => ['label' => 'نمایش در Power BI',         'type' => 'boolean'],
//                'provider_sr_account_user_id'=> ['label' => 'آیدی ارائه‌دهنده',         'type' => 'number'],
//                'right_owner_sr_account_user_id' => ['label' => 'آیدی صاحب حق',        'type' => 'number'],
//                'sport_id'                  => ['label' => 'آیدی ورزش',                'type' => 'number'],
//                'start_time'                => ['label' => 'زمان شروع',                 'type' => 'time'],
//                'status'                    => ['label' => 'وضعیت',                     'type' => 'string'],
//                'title'                     => ['label' => 'عنوان',                     'type' => 'string'],
//                'tunnel_request_id'         => ['label' => 'آیدی درخواست تونل',        'type' => 'number'],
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
//                'event_id'                   => ['label' => 'آیدی رویداد',           'type' => 'number'],
//                'gif_url'                    => ['label' => 'آدرس گیف',               'type' => 'string'],
//                'id'                         => ['label' => 'آیدی',                  'type' => 'number'],
//                'psd'                        => ['label' => 'فایل PSD',               'type' => 'string'],
//                'recording_duration_problem' => ['label' => 'مشکل مدت ضبط',           'type' => 'boolean'],
//                'sd'                         => ['label' => 'کیفیت SD',               'type' => 'string'],
//                'section_type_id'            => ['label' => 'آیدی نوع بخش',          'type' => 'number'],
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
    'max_joins'        => 7,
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
