<?php

$db = new PDO('sqlite:clubhub.sqlite');
$rows = $db->query("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY type DESC, name");
$out = '';
foreach ($rows as $row) {
    $out .= $row['sql'] . ";\n\n";
}
file_put_contents('schema.sql', $out);
echo 'schema.sql written';