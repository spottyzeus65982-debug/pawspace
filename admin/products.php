<?php
$pageTitle   = 'Admin Products';
$adminActive = 'products';
require_once __DIR__ . '/../includes/core/bootstrap.php';
require_once __DIR__ . '/../includes/core/auth.php';
require_once __DIR__ . '/../includes/core/admin-queries.php';
require_admin();   // only accounts with role admin
require PROJECT_ROOT . '/includes/layouts/admin/header.php';

// Table columns. Fill $rows with database data: [['Name', '0812...', ...], ...]
$columns = [
    'Client name',
    'Phone number',
    'Home address',
    'Product',
    'Quantity',
    'Total',
    'Payment method',
    'Delivery status',
];
$rows = admin_product_rows();

render_admin_table($columns, $rows);

require PROJECT_ROOT . '/includes/layouts/admin/footer.php';
