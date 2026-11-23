<?php
/**
 * Friendly 404 page.
 *
 * Apache points ErrorDocument 404 here, so this is what a browser sees when a
 * typed or linked address does not exist. Everything is escaped; the page
 * itself is reached through php/bootstrap.php like every other page.
 */
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

http_response_code(404);
nb_render_error_page(
    404,
    'Page Not Found',
    'The page you asked for does not exist. Check the address, or use the links above.'
);
