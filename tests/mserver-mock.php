<?php

declare(strict_types=1);

/**
 * This file is part of the RealpadTakeout package
 *
 * https://github.com/Spoje-NET/PHP-Realpad-Takeout
 *
 * (c) Spoje.Net IT s.r.o. <http://spojenenet.cz/>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Router for "php -S": mServer which answers /status but stalls on data requests
if (str_starts_with($_SERVER['REQUEST_URI'], '/status')) {
    echo 'Response from POHODA mServer';

    return;
}

sleep(2);
