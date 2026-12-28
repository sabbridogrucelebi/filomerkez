<?php
http_response_code(404); exit; // Güvenlik: dışarıdan çalıştırılamaz (28.12.2026)
echo "proc_open: " . (function_exists('proc_open') ? 'yes' : 'no') . "\n";
echo "exec: " . (function_exists('exec') ? 'yes' : 'no') . "\n";
echo "system: " . (function_exists('system') ? 'yes' : 'no') . "\n";
