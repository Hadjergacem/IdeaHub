
<?php

session_start();

// Delete all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect to Login page
header("Location: ../login.html");
exit;


 ?>
