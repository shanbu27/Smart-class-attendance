<?php
/**
 * Application Configuration
 * -------------------------
 * Central place for URL, QR rotation, GPS anti-cheating, and session settings.
 */

// Base URL used for QR codes. Change 'localhost' to your PC's local Wi-Fi IP
// (e.g. 'http://192.168.1.10/smart_attendance') when testing on a phone!
define('BASE_URL', 'http://localhost/smart_attendance');

// Application name
define('APP_NAME', 'Smart Attendance');

// Session settings
define('SESSION_TIMEOUT_MINUTES', 60);       // Auto-logout after inactivity
define('DEFAULT_SESSION_MINUTES', 10);       // Default QR attendance session length

// Rotating QR Token settings (Anti-cheating)
define('QR_ROTATE_SECONDS', 45);             // Frontend requests a new token every 45s
define('QR_TOKEN_GRACE_SECONDS', 90);        // Old token stays valid for 90s total

// Optional GPS Geofencing (Anti-cheating)
define('GPS_ENABLED', false);                // Set to true to enforce classroom radius
define('CLASSROOM_LAT', 8.2833);             // Example: Wolkite / campus latitude
define('CLASSROOM_LNG', 37.7833);            // Example: Wolkite / campus longitude
define('MAX_GPS_DISTANCE_METERS', 150);      // Allowed radius in meters

// Attendance threshold for low-attendance warning
define('LOW_ATTENDANCE_PERCENT', 75);
