<?php
// Student downloads have been disabled. Assignments and notes are displayed
// as read-only information on assignments.php.
http_response_code(403);
header('Content-Type: text/plain; charset=UTF-8');
echo 'File downloads are disabled for the Student Module.';
exit;
