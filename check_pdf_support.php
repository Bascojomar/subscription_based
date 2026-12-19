<?php

$poppler = 'C:/poppler/Library/bin/pdftoppm.exe';

$command = '"' . $poppler . '" -v 2>&1';

exec($command, $output, $result);

echo '<pre>';
echo "Result: " . $result . "\n";
echo implode("\n", $output);
echo '</pre>';