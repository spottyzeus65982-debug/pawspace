<?php
/**
 * Paw Space helper functions.
 * BASE_URL is calculated automatically from the script location, so the site
 * can live in the web root (http://localhost/) or in a subfolder
 * (http://localhost/paw-space/), and pages can be nested in any depth under
 * the "pages" and "admin" folders.
 */

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
define('BASE_URL', rtrim(preg_replace('#/(pages|admin)(/.*)?$#', '', $scriptDirectory), '/'));

/** Escape text before printing it (prevents XSS). */
function escape_html($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/** Absolute URL from the site root, e.g. url('pages/hotel/hotel.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Format a number as rupiah: 150000 => Rp150.000 */
function format_rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

/** Print a hero section with the background photo from css/photos.css (.hero--{variant}). */
function render_hero(string $variant, string $title, string $text, string $extraHtml = ''): void
{
    echo '<section class="hero hero--' . escape_html($variant) . '">' . "\n";
    echo '  <h1>' . escape_html($title) . '</h1>' . "\n";
    echo '  <p>' . escape_html($text) . '</p>' . "\n";
    if ($extraHtml !== '') {
        echo '  ' . $extraHtml . "\n";
    }
    echo '</section>' . "\n";
}

/** Photo box whose image is set through CSS (css/photos.css). */
function render_photo(string $name, string $label = '', string $extraClass = ''): string
{
    $class = trim('photo photo-' . $name . ' ' . $extraClass);
    return '<div class="' . escape_html($class) . '" role="img" aria-label="' . escape_html($label) . '"></div>';
}

/**
 * Monthly calendar.
 *   $availableDays = days marked with a paw per month, e.g. ['2026-10' => [3, 22, 25]]
 *   $selectedDate  = selected date in 'YYYY-MM-DD' format (optional)
 * The month is chosen with ?month=YYYY-MM (invalid value => current month).
 */
function render_calendar(array $availableDays = [], ?string $selectedDate = null, string $queryParameter = 'month'): string
{
    $rawMonth = $_GET[$queryParameter] ?? '';
    if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', (string) $rawMonth, $matches)) {
        $matches = [null, date('Y'), date('m')];
    }
    $firstDay = new DateTimeImmutable(sprintf('%04d-%02d-01', (int) $matches[1], (int) $matches[2]));
    $previousMonth = $firstDay->modify('-1 month');
    $nextMonth = $firstDay->modify('+1 month');

    $buildMonthLink = function (DateTimeImmutable $month) use ($queryParameter): string {
        return '?' . http_build_query(array_merge($_GET, [$queryParameter => $month->format('Y-m')]));
    };

    $yearMonth = $firstDay->format('Y-m');
    $markedDays = $availableDays[$yearMonth] ?? [];
    $startDayOfWeek = (int) $firstDay->format('w');   // 0 = Sunday
    $daysInMonth = (int) $firstDay->format('t');
    $daysInPreviousMonth = (int) $previousMonth->format('t');

    $cells = [];
    for ($offset = $startDayOfWeek - 1; $offset >= 0; $offset--) {
        $cells[] = ['day' => $daysInPreviousMonth - $offset, 'class' => 'mute'];
    }
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $class = '';
        if (in_array($day, $markedDays, true)) {
            $class = 'avail';
        }
        if ($selectedDate === sprintf('%s-%02d', $yearMonth, $day)) {
            $class .= ' sel';
        }
        $cells[] = ['day' => $day, 'class' => trim($class)];
    }
    for ($day = 1; count($cells) % 7 !== 0; $day++) {
        $cells[] = ['day' => $day, 'class' => 'mute'];
    }

    $html = '<table class="calendar">';
    $html .= '<caption><div class="cal-nav">'
        . '<a href="' . escape_html($buildMonthLink($previousMonth)) . '" aria-label="Previous month">‹</a>'
        . '<span>' . escape_html($firstDay->format('F Y')) . '</span>'
        . '<a href="' . escape_html($buildMonthLink($nextMonth)) . '" aria-label="Next month">›</a>'
        . '</div></caption>';
    $html .= '<thead><tr>';
    foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $dayName) {
        $html .= '<th>' . $dayName . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach (array_chunk($cells, 7) as $week) {
        $html .= '<tr>';
        foreach ($week as $cell) {
            $html .= '<td' . ($cell['class'] ? ' class="' . $cell['class'] . '"' : '') . '><span>' . $cell['day'] . '</span></td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    return $html;
}

/** Admin table. Empty cells are filled with "-" so the layout matches the design. */
function render_admin_table(array $columns, array $rows = [], int $minimumRows = 10): void
{
    echo '<table class="table"><thead><tr>';
    foreach ($columns as $column) {
        echo '<th>' . escape_html($column) . '</th>';
    }
    echo '</tr></thead><tbody>';
    $totalRows = max($minimumRows, count($rows));
    $lastColumnIndex = count($columns) - 1;
    for ($rowIndex = 0; $rowIndex < $totalRows; $rowIndex++) {
        echo '<tr>';
        foreach ($columns as $columnIndex => $column) {
            $value = $rows[$rowIndex][$columnIndex] ?? '-';
            if ($columnIndex === $lastColumnIndex) {
                echo '<td class="actions-cell">' . escape_html($value) . '&nbsp;&nbsp;'
                    . '<button type="button" title="Edit">✎</button>'
                    . '<button type="button" title="Delete">🗑</button></td>';
            } else {
                echo '<td>' . escape_html($value) . '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

/** Convert 'YYYY-MM-DD' to 'mm/dd/YYYY'; use $default when the value is invalid. */
function format_date(?string $isoDate, string $default): string
{
    $date = $isoDate ? DateTimeImmutable::createFromFormat('!Y-m-d', $isoDate) : false;
    return $date ? $date->format('m/d/Y') : $default;
}

/** Paw logo icon (inline SVG, takes the text color so it is white on the dark hero). */
function paw_icon(string $class = 'paw-icon'): string
{
    return '<svg class="' . escape_html($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor">'
        . '<circle cx="4.5" cy="9.5" r="2.5"/><circle cx="9" cy="5.5" r="2.5"/><circle cx="15" cy="5.5" r="2.5"/><circle cx="19.5" cy="9.5" r="2.5"/>'
        . '<path d="M17.34 14.86c-.87-1.02-1.6-1.89-2.48-2.91-.46-.54-1.05-1.08-1.75-1.32-.11-.04-.22-.07-.33-.09-.25-.04-.52-.04-.78-.04s-.53 0-.79.05c-.11.02-.22.05-.33.09-.7.24-1.28.78-1.75 1.32-.87 1.02-1.6 1.89-2.48 2.91-1.31 1.31-2.92 2.76-2.62 4.79.29 1.02 1.02 2.03 2.33 2.32.73.15 3.06-.44 5.54-.44h.18c2.48 0 4.81.58 5.54.44 1.31-.29 2.04-1.31 2.33-2.32.31-2.04-1.3-3.49-2.61-4.8z"/>'
        . '</svg>';
}

/** Small inline icons used by the Figma components (arrow, chevron, search, QR). */
function ui_icon(string $name): string
{
    $icons = [
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>',
        'chevron-left' => '<path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
        'chevron-right' => '<path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
        'search' => '<circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
        'qr' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M14 14h3v3h-3zM18 18h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2z" fill="currentColor"/>',
        'trash' => '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13M10 11v6M14 11v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>',
    ];
    return '<svg class="ui-icon ui-icon--' . escape_html($name) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($icons[$name] ?? '') . '</svg>';
}

/**
 * Modal popup from the Figma components ("You've Made a Reservation", "Added To Cart", ...).
 * It opens when the page URL ends with #{$id} (CSS :target), or immediately when $open is true.
 *   $icon       check | sad | bag | gift
 *   $closeHref  where the dimmed background link goes (default #close just hides a :target popup)
 */
function render_popup(string $id, string $title, string $icon, string $text, string $linkLabel, string $linkHref, bool $open = false, string $closeHref = '#close'): void
{
    $svg = [
        'check' => '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="14" y="14" width="36" height="42" rx="5" fill="none" stroke="#fff" stroke-width="5"/><rect x="22" y="8" width="20" height="11" rx="3" fill="#fff"/><path d="M23 36l6.5 6.5L42 29" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'sad'   => '<svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="26" fill="none" stroke="#281208" stroke-width="4.5"/><circle cx="23" cy="26" r="2.6" fill="#281208"/><circle cx="41" cy="26" r="2.6" fill="#281208"/><path d="M21 44c3-5 8-7 11-7s8 2 11 7" fill="none" stroke="#281208" stroke-width="4.5" stroke-linecap="round"/></svg>',
        'bag'   => '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="10" y="14" width="44" height="38" rx="4" fill="#FFFDF6"/><path d="M23 25c0 7 4 11 9 11s9-4 9-11" fill="none" stroke="#82945B" stroke-width="4.5" stroke-linecap="round"/></svg>',
        'gift'  => '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="10" y="22" width="44" height="12" rx="2" fill="#fff"/><rect x="14" y="36" width="36" height="20" rx="2" fill="#fff"/><path d="M32 22v34" stroke="#82945B" stroke-width="4"/><path d="M32 22c-4-10-14-10-14-4s8 4 14 4zM32 22c4-10 14-10 14-4s-8 4-14 4z" fill="none" stroke="#fff" stroke-width="4" stroke-linejoin="round"/></svg>',
    ];
    echo '<div id="' . escape_html($id) . '" class="popup' . ($open ? ' open' : '') . '" role="dialog" aria-modal="true" aria-labelledby="' . escape_html($id) . '-title">' . "\n";
    echo '  <a class="popup-backdrop" href="' . escape_html($closeHref) . '" aria-label="Close"></a>' . "\n";
    echo '  <div class="popup-box">' . "\n";
    echo '    <h2 id="' . escape_html($id) . '-title">' . escape_html($title) . '</h2>' . "\n";
    echo '    <div class="popup-icon popup-icon--' . escape_html($icon) . '">' . ($svg[$icon] ?? '') . '</div>' . "\n";
    echo '    <p>' . escape_html($text) . '</p>' . "\n";
    echo '    <a class="popup-link" href="' . escape_html($linkHref) . '">' . escape_html($linkLabel) . ' ' . ui_icon('arrow-right') . '</a>' . "\n";
    echo '  </div>' . "\n";
    echo '</div>' . "\n";
}

/**
 * Stylist slider (3 stylists per page, green arrow to go to the next page).
 *   $mode 'hover' = Paw Grooms: photo only, name + role appear over the photo on hover.
 *   $mode 'pick'  = Appointment: card with details and a selectable check mark (radio "stylist",
 *                   submitted with the form whose id is $formId).
 */
function render_stylist_carousel(array $stylists, string $mode = 'hover', string $formId = ''): string
{
    $html  = '<div class="stylist-carousel stylist-carousel--' . escape_html($mode) . '" data-stylist-carousel>' . "\n";
    $html .= '  <button class="sc-arrow sc-prev" type="button" aria-label="Previous stylists" hidden>' . ui_icon('chevron-left') . '</button>' . "\n";
    $html .= '  <div class="sc-viewport"><div class="sc-track">' . "\n";
    foreach ($stylists as $index => $stylist) {
        if ($mode === 'pick') {
            $html .= '    <label class="sc-card sc-pick">'
                . '<input type="radio" name="stylist" value="' . (int) $index . '"' . ($formId !== '' ? ' form="' . escape_html($formId) . '"' : '') . ($index === 0 ? ' checked' : '') . '>'
                . '<span class="sc-photo">' . render_photo($stylist['photo'], $stylist['name']) . '<span class="sc-check">' . ui_icon('check') . '</span></span>'
                . '<span class="sc-info"><strong>' . escape_html($stylist['name']) . '</strong>'
                . '<span>' . escape_html($stylist['role']) . '</span>'
                . '<small>' . escape_html($stylist['rating']) . '</small></span>'
                . '</label>' . "\n";
        } else {
            $html .= '    <article class="sc-card" tabindex="0">'
                . render_photo($stylist['photo'], $stylist['name'])
                . '<div class="sc-hover"><h3>' . escape_html($stylist['name']) . '</h3><p>' . escape_html($stylist['role']) . '</p></div>'
                . '</article>' . "\n";
        }
    }
    $html .= '  </div></div>' . "\n";
    $html .= '  <button class="sc-arrow sc-next" type="button" aria-label="Next stylists">' . ui_icon('chevron-right') . '</button>' . "\n";
    $html .= '</div>';
    return $html;
}

/** Payment method select with the green QR box from the Figma design. */
/** Payment methods offered at every checkout. */
function payment_methods(): array
{
    return ['Qris', 'Bank Transfer', 'E-Wallet', 'Credit/Debit Card', 'Cash'];
}

/** Small line icon for a payment method (green tile in the dropdown). */
function payment_icon(string $method): string
{
    $paths = [
        'Qris'              => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h3M20 17v4"/>',
        'Bank Transfer'     => '<path d="M3 10l9-6 9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/>',
        'E-Wallet'          => '<path d="M4 7a2 2 0 0 1 2-2h11v4"/><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M16 13.5h2"/>',
        'Credit/Debit Card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'Cash'              => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
    ];
    return '<span class="pay-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$method] ?? '') . '</svg></span>';
}

/**
 * Payment method dropdown (Qris, Bank Transfer, E-Wallet, Credit/Debit Card, Cash).
 *   $formId   id of the <form> that must receive the choice when this control sits outside it ('' = inside the form)
 *   $selected method shown first
 * The chosen method is sent as the field "payment"; js/app.js opens and closes the list.
 */
function render_payment_select(string $formId = '', string $selected = 'Qris'): string
{
    $selected = in_array($selected, payment_methods(), true) ? $selected : 'Qris';
    $html  = '<div class="pay-select pay-menu" data-pay-menu>';
    $html .= '<input type="hidden" name="payment" value="' . escape_html($selected) . '"' . ($formId !== '' ? ' form="' . escape_html($formId) . '"' : '') . '>';
    $html .= '<button type="button" class="pay-row pay-current" aria-haspopup="listbox" aria-expanded="false" aria-label="Payment method">'
        . payment_icon($selected) . '<span class="pay-label">' . escape_html($selected) . '</span></button>';
    $html .= '<ul class="pay-options" role="listbox" hidden>';
    foreach (payment_methods() as $method) {
        $html .= '<li><button type="button" class="pay-row" role="option" data-pay-value="' . escape_html($method) . '">'
            . payment_icon($method) . '<span>' . escape_html($method) . '</span></button></li>';
    }
    return $html . '</ul></div>';
}

/** True when every night from $checkIn up to (not including) $checkOut is free. Dates are 'YYYY-MM-DD'. */
function hotel_dates_available(string $checkIn, string $checkOut, array $fullDates): bool
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
    $end   = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
    if (!$start || !$end || $end <= $start) {
        return false;
    }
    for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
        if (in_array($day->format('Y-m-d'), $fullDates, true)) {
            return false;
        }
    }
    return true;
}
