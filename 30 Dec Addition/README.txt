Requirements: PHP 8+, PDO MySQL extension, MySQL/MariaDB.
Import schema.sql into MySQL (or create the users table in your existing qeduser_db).
Set DB_USER and DB_PASS environment variables on the PHP server, or edit config.php.
Deploy the files to a PHP-enabled web server. Open index.php.
Use HTTPS in production. Do not expose config or SQL files publicly; place them outside the web root and adjust require paths, or deny web access to them.
Before production add rate limiting, email verification, password reset, and monitoring. Existing database schemas may require adapting queries. No database connection has been tested against your server.
