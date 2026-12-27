<?php

declare(strict_types=1);

return [
    /*
    | UTC offset (hours) used to decide on which civil day a new moon or a
    | solar term falls. 7.0 is the Vietnamese calendar; 8.0 gives the
    | Chinese calendar.
    */
    'utc_offset' => 7.0,

    'holidays' => [
        /*
        | How many of the five Tết days fall before lunar New Year's Day
        | (0-4). The Prime Minister fixes the real schedule every year.
        */
        'tet_days_before_new_year' => 1,

        /*
        | The second National Day holiday: "auto", "before" or "after" 2/9.
        */
        'national_day_extra' => 'auto',
    ],
];
