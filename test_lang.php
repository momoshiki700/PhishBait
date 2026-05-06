<?php
include 'languages.php';

echo "Testing English:\n";
echo "Title: " . $lang['en']['title'] . "\n";
echo "Register: " . $lang['en']['register'] . "\n";

echo "\nTesting Malay:\n";
echo "Title: " . $lang['ms']['title'] . "\n";
echo "Register: " . $lang['ms']['register'] . "\n";

if ($lang['ms']['register'] == 'Daftar Di Sini') {
    echo "\nSUCCESS: Malay translation found.\n";
} else {
    echo "\nFAILURE: Malay translation incorrect.\n";
}
?>
