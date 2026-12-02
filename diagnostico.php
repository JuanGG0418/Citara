<?php

echo "<h2>Diagnóstico de Citara</h2>";

echo "<p>Directorio actual: " . __DIR__ . "</p>";

echo "<p>Front existe: ";
var_dump(is_dir(__DIR__ . '/Front'));
echo "</p>";

echo "<p>Front/index.php existe: ";
var_dump(file_exists(__DIR__ . '/Front/index.php'));
echo "</p>";

echo "<p>citara/Front/index.php existe: ";
var_dump(file_exists(__DIR__ . '/citara/Front/index.php'));
echo "</p>";