<?php

use SilverStripe\Core\CoreKernel;

// Resolve the Silverstripe CMS bootstrap file
$bootstrapPaths = [
    __DIR__ . '/../vendor/silverstripe/cms/tests/bootstrap.php', // Standalone (project root)
    __DIR__ . '/../../../silverstripe/cms/tests/bootstrap.php',  // Vendor (installed in project)
];

$bootstrapFile = null;
foreach ($bootstrapPaths as $path) {
    if (file_exists($path)) {
        $bootstrapFile = $path;
        break;
    }
}

if (!$bootstrapFile) {
    throw new Exception("Could not verify usage of silverstripe/cms. Please ensure it is installed.");
}

require $bootstrapFile;

// Boot the kernel for pure TestCase support (required for JsonTransactionTest)
global $kernel;
if (!$kernel) {
    $kernel = new CoreKernel(BASE_PATH);
    $kernel->boot(true);
}
