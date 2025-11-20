<?php
// api/config/secrets.php
// small file that store the secert values for the sever 
// passwords - tokens - API keys -..

// we can not open the file directly 
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
  http_response_code(403);
  exit('Forbidden');
}

// secret Admin 
// use with guard.php to protect the admins pages 
// prevent anyone from open admin page from the websites
define('ADMIN_SECRET', 'a3f9c21d0b9990ef8dd44327188b59dcb9f57890e7a322d1180ee91db77b55c4');
