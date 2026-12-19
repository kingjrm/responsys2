<?php
// apcu_stubs.php
if (!function_exists('apcu_fetch')) {
    /**
     * @param string $key
     * @param bool $success
     * @return mixed
     */
    function apcu_fetch($key, &$success = null) {}
}
if (!function_exists('apcu_store')) {
    /**
     * @param string $key
     * @param mixed $var
     * @param int $ttl
     * @return bool
     */
    function apcu_store($key, $var, $ttl = 0) {}
}
if (!function_exists('apcu_delete')) {
    /**
     * @param string $key
     * @return bool
     */
    function apcu_delete($key) {}
}
?>