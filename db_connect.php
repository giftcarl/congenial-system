<?php

define('DB_HOST', 'localhost');      
define('DB_USERNAME', 'root');      
define('DB_PASSWORD', '');           
define('DB_NAME', 'peakpulsegym'); 
define('DB_PORT', 3306);            


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// 3. Create the database connection
// ------------------------------------------------------------
try {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

   
    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {

  
    error_log('Database Connection Error: ' . $e->getMessage());

    http_response_code(500);
    die('
        <div style="font-family: Inter, sans-serif; max-width:600px; margin:80px auto;
                    background:#111827; color:#e5e7eb; padding:30px; border-radius:16px;
                    border:1px solid rgba(255,255,255,0.1); text-align:center;">
            <h2 style="color:#fca311;">Service Temporarily Unavailable</h2>
            <p>We are unable to connect to the database right now. Please try again later.</p>
        </div>
    ');
}

