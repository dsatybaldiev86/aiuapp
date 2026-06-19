<?php

return [
    // Shown on the welcome PDF and used for the portal link.
    'app_name' => env('PORTAL_APP_NAME', 'Students Portal'),

    // Where students log in (frontend route).
    'url' => env('STUDENT_PORTAL_URL', 'http://localhost:3000/student/login'),

    // Placeholder admin contact printed in the PDF footer.
    'admin_contact' => env('ADMIN_CONTACT', 'registrar@example.com'),

    // Student emails are auto-generated as <username>@<domain>.
    'student_email_domain' => env('STUDENT_EMAIL_DOMAIN', 'aiu.edu.kg'),
];
