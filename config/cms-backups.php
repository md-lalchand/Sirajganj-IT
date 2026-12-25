<?php

return [
    'local_disk' => env('CMS_BACKUP_LOCAL_DISK', 'cms_backups_local'),
    'remote_disk' => env('CMS_BACKUP_REMOTE_DISK', 'cms_backups_remote'),
    'retention_days' => (int) env('CMS_BACKUP_RETENTION_DAYS', 7),
    'schedule_at' => env('CMS_BACKUP_SCHEDULE_AT', '02:00'),
    'mysql_dump_binary' => env('CMS_BACKUP_MYSQL_DUMP_BINARY', 'mysqldump'),
    'mysql_client_binary' => env('CMS_BACKUP_MYSQL_CLIENT_BINARY', 'mysql'),
    'pgsql_dump_binary' => env('CMS_BACKUP_PGSQL_DUMP_BINARY', 'pg_dump'),
    'pgsql_client_binary' => env('CMS_BACKUP_PGSQL_CLIENT_BINARY', 'psql'),
];
