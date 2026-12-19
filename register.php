<?php
// Public self-registration is disabled. Accounts must be created by Admin.
header("Location: index.html?registration=admin_only");
exit;
