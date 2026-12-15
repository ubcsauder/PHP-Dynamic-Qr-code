<?php
require_once BASE_PATH . '/config/config.php';

// Get Input data from query string
$order_by	= filter_input(INPUT_GET, 'order_by');
$order_dir	= filter_input(INPUT_GET, 'order_dir');
$search_str	= filter_input(INPUT_GET, 'search_str');

// If filter types are not selected we show latest added data first
if (!is_string($order_by) || !isset($options[$order_by])) {
	$order_by = 'id';
}

if (!in_array($order_dir, ['Asc', 'Desc'], true)) {
	$order_dir = 'Desc';
}

// Start building query according to input parameters
// If search string

if (is_string($search_str) && $search_str !== '') {
    $terms = array_map(fn ($column) => $column . ' LIKE ?', $search_fields);
    $db->where('(' . implode(' OR ', $terms) . ')', array_fill(0, count($terms), '%' . $search_str . '%'));
}

// If order direction option selected
$db->orderBy($order_by, $order_dir);


?>
