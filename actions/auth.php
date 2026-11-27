<?php
// Authentication has no action-handler POST actions; access remains on the existing login route.
http_response_code(400);
exit('Unknown action.');
