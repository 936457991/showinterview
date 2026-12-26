<?php
// Async views are meaningless if views are hidden; also saves an extra request.
if (pk_is_checked('async_view') && !pk_is_checked('hide_post_views')) {
    $async_view_id = get_the_ID();
    if ($async_view_id) {
        echo '<script ' . (pk_is_pjax() ? 'data-instant' : '') . '>$(function() {window.Puock.asyncCacheViews(' . $async_view_id . ')})</script>';
    }
}
