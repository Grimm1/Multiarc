<?php
/**
 * Temporary script to generate multiarc.pot using WP-CLI PHAR
 * Run once, then delete this file.
 */

// Path to the wp-cli.phar you downloaded
$phar_path = __DIR__ . '/wp-cli.phar';

if (!file_exists($phar_path)) {
    die("wp-cli.phar not found. Download it into the plugin folder.\n");
}

// Command to execute
$command = sprintf(
    'php %s i18n make-pot . languages/multiarc.pot --domain=multiarc --exclude=node_modules,assets,vendor,tests',
    escapeshellarg($phar_path)
);

echo "<pre>Running: $command\n\n";

// Execute and show output
passthru($command, $return_code);

echo "\n\nReturn code: $return_code\n";

if ($return_code === 0) {
    echo "SUCCESS! languages/multiarc.pot has been generated.\n";
    echo "You can now delete generate-pot.php and wp-cli.phar.\n";
} else {
    echo "Error generating POT file.\n";
}
?>