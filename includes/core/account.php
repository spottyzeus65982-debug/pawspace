<?php
/**
 * Account Center icons and sample data (NEW file).
 * The arrays below are sample data in the same style as core/data.php:
 * replace them with database query results later, the pages keep working.
 */

/** Inline line icons used by the login and Account Center pages. */
function account_icon(string $name): string
{
    $s = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $icons = [
        'user'     => '<circle cx="12" cy="12" r="9" ' . $s . '/><circle cx="12" cy="10" r="3" ' . $s . '/><path d="M6.5 18.5c1.6-2.6 3.4-3.5 5.5-3.5s3.9.9 5.5 3.5" ' . $s . '/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2" ' . $s . '/><path d="M3.5 10h17M8 3v4M16 3v4" ' . $s . '/>',
        'receipt'  => '<path d="M6 3h10a2 2 0 0 1 2 2v14l-3-2-3 2-3-2-3 2V5a2 2 0 0 1 2-2zM9 8h6M9 12h6" ' . $s . '/>',
        'edit'     => '<path d="M5 19h4L19.5 8.5a2.1 2.1 0 0 0-3-3L6 16v3zM14.5 7.5l3 3" ' . $s . '/>',
        'eye'      => '<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12z" ' . $s . '/><circle cx="12" cy="12" r="3" ' . $s . '/>',
        'eye-off'  => '<path d="M3 3l18 18M10.6 6a9.6 9.6 0 0 1 1.4-.1c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 3.9M6.4 7.6A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1.4 0 2.7-.4 3.8-.9M9.9 9.9a3 3 0 0 0 4.2 4.2" ' . $s . '/>',
        'bell'     => '<path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15L6 17zM10 21h4" ' . $s . '/>',
        'scissors' => '<circle cx="7" cy="6.5" r="2.5" ' . $s . '/><circle cx="7" cy="17.5" r="2.5" ' . $s . '/><path d="M9 8l10 9M9 16L19 7" ' . $s . '/>',
        'hotel'    => '<rect x="5" y="3.5" width="14" height="17" rx="1.5" ' . $s . '/><path d="M9 8h1M14 8h1M9 12h1M14 12h1M10.5 20.5v-4h3v4" ' . $s . '/>',
        'box'      => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3zM4 7.5l8 4.5 8-4.5M12 12v9" ' . $s . '/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18" ' . $s . '/>',
        'plus'     => '<path d="M12 5v14M5 12h14" ' . $s . '/>',
        'chevron-left'  => '<path d="M15 5l-7 7 7 7" ' . $s . '/>',
        'chevron-right' => '<path d="M9 5l7 7-7 7" ' . $s . '/>',
        'chevron-down'  => '<path d="M6 9l6 6 6-6" ' . $s . '/>',
        'google'   => '<path fill="#4285F4" d="M23 12.3c0-.8-.1-1.5-.2-2.2H12v4.2h6.2a5.3 5.3 0 0 1-2.3 3.5v2.9h3.7c2.2-2 3.4-5 3.4-8.4z"/><path fill="#34A853" d="M12 24c3.1 0 5.7-1 7.6-2.8l-3.7-2.9c-1 .7-2.3 1.1-3.9 1.1-3 0-5.5-2-6.4-4.8H1.8v3A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.6 14.6a7.2 7.2 0 0 1 0-4.6V7H1.8a12 12 0 0 0 0 10.8l3.8-3.2z"/><path fill="#EA4335" d="M12 4.8c1.7 0 3.2.6 4.4 1.7l3.3-3.3A12 12 0 0 0 1.8 7l3.8 3c.9-2.8 3.4-5.2 6.4-5.2z"/>',
    ];
    return '<svg class="acc-icon acc-icon--' . escape_html($name) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($icons[$name] ?? '') . '</svg>';
}

/** Round photo (profile / pet). Without a photo a paw placeholder is shown. */
function account_avatar(string $file, string $label): string
{
    if ($file === '') {
        return '<span class="acc-avatar acc-avatar--empty" role="img" aria-label="' . escape_html($label) . '">' . paw_icon('acc-avatar-paw') . '</span>';
    }
    return '<span class="acc-avatar" role="img" aria-label="' . escape_html($label) . '" style="background-image:url(\'' . escape_html(url('images/' . $file)) . '\')"></span>';
}

/** Left menu of the Account Center: key => [label, icon, page]. */
$accountMenu = [
    'profile'  => ['Profile',          'user',     'pages/account/profile.php'],
    'calendar' => ['Calendar',         'calendar', 'pages/account/calendar.php'],
    'history'  => ['Purchase history', 'receipt',  'pages/account/purchase-history.php'],
];

/** Calendar page: numbers at the top right. */
$calendarStats = ['appointments' => 3, 'bookings' => 2];

/** Calendar page: "Pending reminder" list. */
$reminders = [
    ['date' => 'Saturday, 2 January 2026',  'time' => '11:00 AM'],
    ['date' => 'Thursday, 14 January 2026', 'time' => '05:00 PM'],
    ['date' => 'Friday, 3 April 2026',      'time' => '02:00 PM'],
];

/** Calendar page: "Preview" list. type = appointment | booking. */
$calendarPreview = [
    ['type' => 'appointment', 'date' => 'Saturday, 2 January 2026',  'time' => '01:00 PM - 02:00 PM', 'detail' => 'Paw Grooms appointment'],
    ['type' => 'booking',     'date' => 'Thursday, 14 January 2026', 'time' => '01/14/26 - 01/18/26',  'detail' => 'Paw Hotel booking'],
    ['type' => 'appointment', 'date' => 'Friday, 3 April 2026',      'time' => '04:00 PM - 05:00 PM', 'detail' => 'Paw Grooms appointment'],
    ['type' => 'booking',     'date' => 'Saturday, 2 October 2026',  'time' => '10/2/26 - 10/6/26',   'detail' => 'Paw Hotel booking'],
];

/** Purchase history. status = Pending | Shipped | Completed. */
$purchases = [
    ['date' => '7 Apr 2026',  'code' => '#198-APC', 'status' => 'Shipped',   'image' => 'purchase-1.jpg', 'category' => 'Cat Wet Recipe', 'name' => 'Grain & Green Pea Pate Recipe 3 oz',  'quantity' => 1, 'total' => 70000],
    ['date' => '29 Feb 2026', 'code' => '#222-APC', 'status' => 'Completed', 'image' => 'purchase-2.jpg', 'category' => 'Cat Dry Recipe', 'name' => 'Grain Free Chicken & Green Pea Formula', 'quantity' => 1, 'total' => 150000],
    ['date' => '1 Jan 2026',  'code' => '#025-APC', 'status' => 'Completed', 'image' => 'purchase-3.jpg', 'category' => 'Cat Dry Recipe', 'name' => 'Grain Free Green Pea & Duck Cat Food',  'quantity' => 1, 'total' => 154000],
];
