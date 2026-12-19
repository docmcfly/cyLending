<?php

/**
 *
 * This file is part of the "lending" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

// Loads the autoloader of a TYPO3 core (set TYPO3_AUTOLOAD to its vendor/autoload.php; Composer projects: vendor/autoload.php)
// and the classes of this extension, if they are not installed by Composer.
$autoload = getenv('TYPO3_AUTOLOAD') ?: dirname(__DIR__, 5) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Autoloader not found. Set TYPO3_AUTOLOAD=/path/to/vendor/autoload.php\n");
    exit(1);
}
$loader = require $autoload;
$loader->addPsr4('Cylancer\\CyLending\\', dirname(__DIR__, 2) . '/Classes/');
$loader->addPsr4('Cylancer\\CyLending\\Tests\\', dirname(__DIR__) . '/');
