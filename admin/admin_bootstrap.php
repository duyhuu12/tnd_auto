<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';
require_admin();
$currentAdmin = current_user();

if (!function_exists('admin_column_exists')) {
    function admin_column_exists(mysqli $conn, string $table, string $column): bool
    {
        static $cache = [];
        $key = $table . '.' . $column;

        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        $cache[$key] = $result instanceof mysqli_result && $result->num_rows > 0;

        if ($result instanceof mysqli_result) {
            $result->free();
        }

        return $cache[$key];
    }
}
?>
