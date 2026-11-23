<?php
/**
 * The CAPTCHA image endpoint.
 *
 * This is the only file that may draw the CAPTCHA, so the answer stays in the
 * server session and is never exposed to the browser. Each request creates a
 * brand-new code; the previous one is replaced inside nb_captcha_generate().
 */
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

nb_captcha_render();
