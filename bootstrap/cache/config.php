<?php return array (
  'broadcasting' => 
  array (
    'default' => 'log',
    'connections' => 
    array (
      'reverb' => 
      array (
        'driver' => 'reverb',
        'key' => NULL,
        'secret' => NULL,
        'app_id' => NULL,
        'options' => 
        array (
          'host' => NULL,
          'port' => 443,
          'scheme' => 'https',
          'useTLS' => true,
        ),
        'client_options' => 
        array (
        ),
      ),
      'pusher' => 
      array (
        'driver' => 'pusher',
        'key' => NULL,
        'secret' => NULL,
        'app_id' => NULL,
        'options' => 
        array (
          'cluster' => NULL,
          'host' => 'api-mt1.pusher.com',
          'port' => 443,
          'scheme' => 'https',
          'encrypted' => true,
          'useTLS' => true,
        ),
        'client_options' => 
        array (
        ),
      ),
      'ably' => 
      array (
        'driver' => 'ably',
        'key' => NULL,
      ),
      'log' => 
      array (
        'driver' => 'log',
      ),
      'null' => 
      array (
        'driver' => 'null',
      ),
    ),
  ),
  'concurrency' => 
  array (
    'default' => 'process',
  ),
  'cors' => 
  array (
    'paths' => 
    array (
      0 => 'api/*',
      1 => 'sanctum/csrf-cookie',
    ),
    'allowed_methods' => 
    array (
      0 => '*',
    ),
    'allowed_origins' => 
    array (
      0 => '*',
    ),
    'allowed_origins_patterns' => 
    array (
    ),
    'allowed_headers' => 
    array (
      0 => '*',
    ),
    'exposed_headers' => 
    array (
    ),
    'max_age' => 0,
    'supports_credentials' => false,
  ),
  'hashing' => 
  array (
    'driver' => 'bcrypt',
    'bcrypt' => 
    array (
      'rounds' => '12',
      'verify' => true,
      'limit' => NULL,
    ),
    'argon' => 
    array (
      'memory' => 65536,
      'threads' => 1,
      'time' => 4,
      'verify' => true,
    ),
    'rehash_on_login' => true,
  ),
  'view' => 
  array (
    'paths' => 
    array (
      0 => 'C:\\wamp64\\www\\laravel\\luxybiz\\resources\\views',
    ),
    'compiled' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\framework\\views',
  ),
  'app' => 
  array (
    'name' => 'Laravel',
    'env' => 'local',
    'debug' => true,
    'url' => 'http://localhost',
    'frontend_url' => 'http://localhost:3000',
    'asset_url' => NULL,
    'timezone' => 'UTC',
    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_US',
    'cipher' => 'AES-256-CBC',
    'key' => 'base64:+kVGtwrPJWhI6+ftN9CnzB/uCUv0TEearSN4YRfRhBI=',
    'previous_keys' => 
    array (
    ),
    'maintenance' => 
    array (
      'driver' => 'file',
      'store' => 'database',
    ),
    'providers' => 
    array (
      0 => 'Illuminate\\Auth\\AuthServiceProvider',
      1 => 'Illuminate\\Broadcasting\\BroadcastServiceProvider',
      2 => 'Illuminate\\Bus\\BusServiceProvider',
      3 => 'Illuminate\\Cache\\CacheServiceProvider',
      4 => 'Illuminate\\Foundation\\Providers\\ConsoleSupportServiceProvider',
      5 => 'Illuminate\\Concurrency\\ConcurrencyServiceProvider',
      6 => 'Illuminate\\Cookie\\CookieServiceProvider',
      7 => 'Illuminate\\Database\\DatabaseServiceProvider',
      8 => 'Illuminate\\Encryption\\EncryptionServiceProvider',
      9 => 'Illuminate\\Filesystem\\FilesystemServiceProvider',
      10 => 'Illuminate\\Foundation\\Providers\\FoundationServiceProvider',
      11 => 'Illuminate\\Hashing\\HashServiceProvider',
      12 => 'Illuminate\\Mail\\MailServiceProvider',
      13 => 'Illuminate\\Notifications\\NotificationServiceProvider',
      14 => 'Illuminate\\Pagination\\PaginationServiceProvider',
      15 => 'Illuminate\\Auth\\Passwords\\PasswordResetServiceProvider',
      16 => 'Illuminate\\Pipeline\\PipelineServiceProvider',
      17 => 'Illuminate\\Queue\\QueueServiceProvider',
      18 => 'Illuminate\\Redis\\RedisServiceProvider',
      19 => 'Illuminate\\Session\\SessionServiceProvider',
      20 => 'Illuminate\\Translation\\TranslationServiceProvider',
      21 => 'Illuminate\\Validation\\ValidationServiceProvider',
      22 => 'Illuminate\\View\\ViewServiceProvider',
      23 => 'App\\Providers\\AppServiceProvider',
      24 => 'App\\Providers\\PaymentServiceProvider',
    ),
    'aliases' => 
    array (
      'App' => 'Illuminate\\Support\\Facades\\App',
      'Arr' => 'Illuminate\\Support\\Arr',
      'Artisan' => 'Illuminate\\Support\\Facades\\Artisan',
      'Auth' => 'Illuminate\\Support\\Facades\\Auth',
      'Benchmark' => 'Illuminate\\Support\\Benchmark',
      'Blade' => 'Illuminate\\Support\\Facades\\Blade',
      'Broadcast' => 'Illuminate\\Support\\Facades\\Broadcast',
      'Bus' => 'Illuminate\\Support\\Facades\\Bus',
      'Cache' => 'Illuminate\\Support\\Facades\\Cache',
      'Concurrency' => 'Illuminate\\Support\\Facades\\Concurrency',
      'Config' => 'Illuminate\\Support\\Facades\\Config',
      'Context' => 'Illuminate\\Support\\Facades\\Context',
      'Cookie' => 'Illuminate\\Support\\Facades\\Cookie',
      'Crypt' => 'Illuminate\\Support\\Facades\\Crypt',
      'Date' => 'Illuminate\\Support\\Facades\\Date',
      'DB' => 'Illuminate\\Support\\Facades\\DB',
      'Eloquent' => 'Illuminate\\Database\\Eloquent\\Model',
      'Event' => 'Illuminate\\Support\\Facades\\Event',
      'File' => 'Illuminate\\Support\\Facades\\File',
      'Gate' => 'Illuminate\\Support\\Facades\\Gate',
      'Hash' => 'Illuminate\\Support\\Facades\\Hash',
      'Http' => 'Illuminate\\Support\\Facades\\Http',
      'Js' => 'Illuminate\\Support\\Js',
      'Lang' => 'Illuminate\\Support\\Facades\\Lang',
      'Log' => 'Illuminate\\Support\\Facades\\Log',
      'Mail' => 'Illuminate\\Support\\Facades\\Mail',
      'Notification' => 'Illuminate\\Support\\Facades\\Notification',
      'Number' => 'Illuminate\\Support\\Number',
      'Password' => 'Illuminate\\Support\\Facades\\Password',
      'Process' => 'Illuminate\\Support\\Facades\\Process',
      'Queue' => 'Illuminate\\Support\\Facades\\Queue',
      'RateLimiter' => 'Illuminate\\Support\\Facades\\RateLimiter',
      'Redirect' => 'Illuminate\\Support\\Facades\\Redirect',
      'Request' => 'Illuminate\\Support\\Facades\\Request',
      'Response' => 'Illuminate\\Support\\Facades\\Response',
      'Route' => 'Illuminate\\Support\\Facades\\Route',
      'Schedule' => 'Illuminate\\Support\\Facades\\Schedule',
      'Schema' => 'Illuminate\\Support\\Facades\\Schema',
      'Session' => 'Illuminate\\Support\\Facades\\Session',
      'Storage' => 'Illuminate\\Support\\Facades\\Storage',
      'Str' => 'Illuminate\\Support\\Str',
      'Uri' => 'Illuminate\\Support\\Uri',
      'URL' => 'Illuminate\\Support\\Facades\\URL',
      'Validator' => 'Illuminate\\Support\\Facades\\Validator',
      'View' => 'Illuminate\\Support\\Facades\\View',
      'Vite' => 'Illuminate\\Support\\Facades\\Vite',
    ),
  ),
  'auth' => 
  array (
    'defaults' => 
    array (
      'guard' => 'web',
      'passwords' => 'users',
    ),
    'guards' => 
    array (
      'web' => 
      array (
        'driver' => 'session',
        'provider' => 'users',
      ),
    ),
    'providers' => 
    array (
      'users' => 
      array (
        'driver' => 'eloquent',
        'model' => 'App\\Models\\User',
      ),
    ),
    'passwords' => 
    array (
      'users' => 
      array (
        'provider' => 'users',
        'table' => 'password_reset_tokens',
        'expire' => 60,
        'throttle' => 60,
      ),
    ),
    'password_timeout' => 10800,
  ),
  'booking' => 
  array (
    'insurance_per_traveler' => 
    array (
      'USD' => 85.0,
      'INR' => 6500.0,
      'EUR' => 80.0,
      'GBP' => 70.0,
    ),
    'max_travelers' => 10,
    'tour_start_time' => '09:00',
    'credits_enabled' => false,
    'cutoff_days' => 5,
    'payment_link_hours' => 72,
  ),
  'cache' => 
  array (
    'default' => 'database',
    'stores' => 
    array (
      'array' => 
      array (
        'driver' => 'array',
        'serialize' => false,
      ),
      'session' => 
      array (
        'driver' => 'session',
        'key' => '_cache',
      ),
      'database' => 
      array (
        'driver' => 'database',
        'connection' => NULL,
        'table' => 'cache',
        'lock_connection' => NULL,
        'lock_table' => NULL,
      ),
      'file' => 
      array (
        'driver' => 'file',
        'path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\framework/cache/data',
        'lock_path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\framework/cache/data',
      ),
      'memcached' => 
      array (
        'driver' => 'memcached',
        'persistent_id' => NULL,
        'sasl' => 
        array (
          0 => NULL,
          1 => NULL,
        ),
        'options' => 
        array (
        ),
        'servers' => 
        array (
          0 => 
          array (
            'host' => '127.0.0.1',
            'port' => 11211,
            'weight' => 100,
          ),
        ),
      ),
      'redis' => 
      array (
        'driver' => 'redis',
        'connection' => 'cache',
        'lock_connection' => 'default',
      ),
      'dynamodb' => 
      array (
        'driver' => 'dynamodb',
        'key' => '',
        'secret' => '',
        'region' => 'us-east-1',
        'table' => 'cache',
        'endpoint' => NULL,
      ),
      'octane' => 
      array (
        'driver' => 'octane',
      ),
      'failover' => 
      array (
        'driver' => 'failover',
        'stores' => 
        array (
          0 => 'database',
          1 => 'array',
        ),
      ),
    ),
    'prefix' => 'laravel-cache-',
  ),
  'database' => 
  array (
    'default' => 'mysql',
    'connections' => 
    array (
      'sqlite' => 
      array (
        'driver' => 'sqlite',
        'url' => NULL,
        'database' => 'db_luxybiz',
        'prefix' => '',
        'foreign_key_constraints' => true,
        'busy_timeout' => NULL,
        'journal_mode' => NULL,
        'synchronous' => NULL,
        'transaction_mode' => 'DEFERRED',
      ),
      'mysql' => 
      array (
        'driver' => 'mysql',
        'url' => NULL,
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'db_luxybiz',
        'username' => 'root',
        'password' => '',
        'unix_socket' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'strict' => true,
        'engine' => NULL,
        'options' => 
        array (
        ),
      ),
      'mariadb' => 
      array (
        'driver' => 'mariadb',
        'url' => NULL,
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'db_luxybiz',
        'username' => 'root',
        'password' => '',
        'unix_socket' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'strict' => true,
        'engine' => NULL,
        'options' => 
        array (
        ),
      ),
      'pgsql' => 
      array (
        'driver' => 'pgsql',
        'url' => NULL,
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'db_luxybiz',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => 'public',
        'sslmode' => 'prefer',
      ),
      'sqlsrv' => 
      array (
        'driver' => 'sqlsrv',
        'url' => NULL,
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'db_luxybiz',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
      ),
    ),
    'migrations' => 
    array (
      'table' => 'migrations',
      'update_date_on_publish' => true,
    ),
    'redis' => 
    array (
      'client' => 'phpredis',
      'options' => 
      array (
        'cluster' => 'redis',
        'prefix' => 'laravel-database-',
        'persistent' => false,
      ),
      'default' => 
      array (
        'url' => NULL,
        'host' => '127.0.0.1',
        'username' => NULL,
        'password' => NULL,
        'port' => '6379',
        'database' => '0',
        'max_retries' => 3,
        'backoff_algorithm' => 'decorrelated_jitter',
        'backoff_base' => 100,
        'backoff_cap' => 1000,
      ),
      'cache' => 
      array (
        'url' => NULL,
        'host' => '127.0.0.1',
        'username' => NULL,
        'password' => NULL,
        'port' => '6379',
        'database' => '1',
        'max_retries' => 3,
        'backoff_algorithm' => 'decorrelated_jitter',
        'backoff_base' => 100,
        'backoff_cap' => 1000,
      ),
    ),
  ),
  'filesystems' => 
  array (
    'default' => 'local',
    'disks' => 
    array (
      'local' => 
      array (
        'driver' => 'local',
        'root' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\app/private',
        'serve' => true,
        'throw' => false,
        'report' => false,
      ),
      'public' => 
      array (
        'driver' => 'local',
        'root' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\app/public',
        'url' => 'http://localhost/storage',
        'visibility' => 'public',
        'throw' => false,
        'report' => false,
      ),
      's3' => 
      array (
        'driver' => 's3',
        'key' => '',
        'secret' => '',
        'region' => 'us-east-1',
        'bucket' => '',
        'url' => NULL,
        'endpoint' => NULL,
        'use_path_style_endpoint' => false,
        'throw' => false,
        'report' => false,
      ),
    ),
    'links' => 
    array (
      'C:\\wamp64\\www\\laravel\\luxybiz\\public\\storage' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\app/public',
    ),
  ),
  'logging' => 
  array (
    'default' => 'stack',
    'deprecations' => 
    array (
      'channel' => NULL,
      'trace' => false,
    ),
    'channels' => 
    array (
      'stack' => 
      array (
        'driver' => 'stack',
        'channels' => 
        array (
          0 => 'single',
        ),
        'ignore_exceptions' => false,
      ),
      'single' => 
      array (
        'driver' => 'single',
        'path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\logs/laravel.log',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'daily' => 
      array (
        'driver' => 'daily',
        'path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\logs/laravel.log',
        'level' => 'debug',
        'days' => 14,
        'replace_placeholders' => true,
      ),
      'slack' => 
      array (
        'driver' => 'slack',
        'url' => NULL,
        'username' => 'Laravel',
        'emoji' => ':boom:',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'papertrail' => 
      array (
        'driver' => 'monolog',
        'level' => 'debug',
        'handler' => 'Monolog\\Handler\\SyslogUdpHandler',
        'handler_with' => 
        array (
          'host' => NULL,
          'port' => NULL,
          'connectionString' => 'tls://:',
        ),
        'processors' => 
        array (
          0 => 'Monolog\\Processor\\PsrLogMessageProcessor',
        ),
      ),
      'stderr' => 
      array (
        'driver' => 'monolog',
        'level' => 'debug',
        'handler' => 'Monolog\\Handler\\StreamHandler',
        'handler_with' => 
        array (
          'stream' => 'php://stderr',
        ),
        'formatter' => NULL,
        'processors' => 
        array (
          0 => 'Monolog\\Processor\\PsrLogMessageProcessor',
        ),
      ),
      'syslog' => 
      array (
        'driver' => 'syslog',
        'level' => 'debug',
        'facility' => 8,
        'replace_placeholders' => true,
      ),
      'errorlog' => 
      array (
        'driver' => 'errorlog',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'null' => 
      array (
        'driver' => 'monolog',
        'handler' => 'Monolog\\Handler\\NullHandler',
      ),
      'emergency' => 
      array (
        'path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\logs/laravel.log',
      ),
    ),
  ),
  'mail' => 
  array (
    'default' => 'smtp',
    'mailers' => 
    array (
      'smtp' => 
      array (
        'transport' => 'smtp',
        'scheme' => NULL,
        'url' => NULL,
        'host' => 'smtp.gmail.com',
        'port' => '587',
        'username' => 'noreplyextrememedia08@gmail.com',
        'password' => 'rlpyzwrrnfpqmqyx',
        'timeout' => NULL,
        'local_domain' => 'localhost',
      ),
      'ses' => 
      array (
        'transport' => 'ses',
      ),
      'postmark' => 
      array (
        'transport' => 'postmark',
      ),
      'resend' => 
      array (
        'transport' => 'resend',
      ),
      'sendmail' => 
      array (
        'transport' => 'sendmail',
        'path' => '/usr/sbin/sendmail -bs -i',
      ),
      'log' => 
      array (
        'transport' => 'log',
        'channel' => NULL,
      ),
      'array' => 
      array (
        'transport' => 'array',
      ),
      'failover' => 
      array (
        'transport' => 'failover',
        'mailers' => 
        array (
          0 => 'smtp',
          1 => 'log',
        ),
        'retry_after' => 60,
      ),
      'roundrobin' => 
      array (
        'transport' => 'roundrobin',
        'mailers' => 
        array (
          0 => 'ses',
          1 => 'postmark',
        ),
        'retry_after' => 60,
      ),
    ),
    'from' => 
    array (
      'address' => 'noreplyextrememedia08@gmail.com',
      'name' => 'LuxyBiz Admin',
    ),
    'markdown' => 
    array (
      'theme' => 'default',
      'paths' => 
      array (
        0 => 'C:\\wamp64\\www\\laravel\\luxybiz\\resources\\views/vendor/mail',
      ),
      'extensions' => 
      array (
      ),
    ),
  ),
  'permissions' => 
  array (
    'groups' => 
    array (
      'Users' => 
      array (
        'admin.users.view' => 'View users',
        'admin.users.create' => 'Create users',
        'admin.users.edit' => 'Edit users (including activate / deactivate)',
        'admin.users.delete' => 'Delete users',
      ),
      'Roles' => 
      array (
        'admin.roles.view' => 'View roles',
        'admin.roles.create' => 'Create roles',
        'admin.roles.edit' => 'Edit roles and their permissions',
        'admin.roles.delete' => 'Delete roles',
      ),
      'Bookings' => 
      array (
        'admin.bookings.view' => 'View bookings (list and detail)',
        'admin.bookings.edit' => 'Edit bookings',
        'admin.bookings.export' => 'Export bookings to CSV',
      ),
      'Payments' => 
      array (
        'admin.payments.view' => 'View payments (list and detail)',
        'admin.payments.events.view' => 'View payment activity',
        'admin.payments.link.create' => 'Create online payment links for a booking',
      ),
      'Payment settings' => 
      array (
        'admin.settings.gateway.view' => 'View payment gateway settings',
        'admin.settings.gateway.edit' => 'Change payment gateway settings (keys, routing, test connection)',
      ),
      'Cancellation settings' => 
      array (
        'admin.settings.cancellation.view' => 'View cancellation rules',
        'admin.settings.cancellation.edit' => 'Change cancellation rules (refund percentages and fees)',
      ),
      'Cancellations' => 
      array (
        'admin.cancellations.view' => 'View cancellation requests',
        'admin.cancellations.override' => 'Change the refund amount of a cancellation request (reason required)',
        'admin.cancellations.decide' => 'Approve or reject cancellation requests (emails the customer)',
        'admin.cancellations.create' => 'Start a cancellation from a booking (whole booking or selected travelers, and mark a single-room adjustment as done)',
        'admin.cancellations.complete' => 'Mark a refund as paid (cancels the booking)',
      ),
      'Customer documents' => 
      array (
        'admin.documents.view' => 'See the list of documents on a booking (passport, visa, tickets, insurance)',
        'admin.documents.download' => 'Download a copy of a customer document (every download is logged)',
        'admin.documents.upload' => 'Upload customer documents',
        'admin.documents.delete' => 'Delete customer documents',
        'admin.documents.access_log' => 'See who opened or downloaded the documents of a booking',
      ),
      'Health and intake' => 
      array (
        'admin.health.view' => 'See the health and intake information of a booking (restricted; every view is logged)',
        'admin.health.edit' => 'Change the health notes of a traveler (logged)',
        'admin.health.access_log' => 'See who viewed or changed the health information of a booking',
      ),
      'Assisted bookings' => 
      array (
        'admin.assisted.view' => 'See the list of bookings made by staff for customers',
        'admin.assisted.create' => 'Make a booking for a customer (search customers, create a customer, choose tour and departure)',
      ),
      'Tour Categories' => 
      array (
        'admin.tour-categories.view' => 'View tour categories',
        'admin.tour-categories.create' => 'Create tour categories',
        'admin.tour-categories.edit' => 'Edit tour categories',
        'admin.tour-categories.delete' => 'Delete tour categories',
      ),
      'Tours' => 
      array (
        'admin.tours.view' => 'View tours',
        'admin.tours.create' => 'Create tours',
        'admin.tours.edit' => 'Edit tours',
        'admin.tours.delete' => 'Delete tours',
        'admin.tours.preview' => 'Preview tours',
        'admin.tours.duplicate' => 'Duplicate tours',
        'admin.tours.publish' => 'Publish or unpublish tours',
        'admin.tours.permanent-delete' => 'Permanently delete tours',
        'admin.tours.itinerary.view' => 'View tour itineraries',
        'admin.tours.itinerary.create' => 'Add itinerary days',
        'admin.tours.itinerary.edit' => 'Edit itinerary days',
        'admin.tours.itinerary.delete' => 'Delete itinerary days',
        'admin.tours.gallery.delete' => 'Delete tour gallery images',
      ),
      'Tour Packages' => 
      array (
        'admin.tour-packages.view' => 'View tour packages',
        'admin.tour-packages.create' => 'Create tour packages',
        'admin.tour-packages.edit' => 'Edit tour packages',
        'admin.tour-packages.delete' => 'Delete tour packages',
      ),
      'Objectives' => 
      array (
        'admin.objectives.view' => 'View objectives',
        'admin.objectives.create' => 'Create objectives',
        'admin.objectives.edit' => 'Edit objectives',
        'admin.objectives.delete' => 'Delete objectives',
      ),
      'Customers' => 
      array (
        'admin.customers.view' => 'See the Customers menu: the list of customers, their bookings and (with the documents permission) their documents',
      ),
      'CMS Pages' => 
      array (
        'admin.cms.pages.view' => 'View CMS pages',
        'admin.cms.pages.create' => 'Create CMS pages',
        'admin.cms.pages.edit' => 'Edit CMS pages',
        'admin.cms.pages.delete' => 'Delete CMS pages',
        'admin.cms.pages.publish' => 'Publish or unpublish CMS pages',
      ),
      'Homepage' => 
      array (
        'admin.cms.homepage.view' => 'View homepage settings',
        'admin.cms.homepage.edit' => 'Edit homepage content and sections',
      ),
      'Testimonials' => 
      array (
        'admin.cms.testimonials.view' => 'View testimonials',
        'admin.cms.testimonials.create' => 'Create testimonials',
        'admin.cms.testimonials.edit' => 'Edit testimonials',
        'admin.cms.testimonials.delete' => 'Delete testimonials',
        'admin.cms.testimonials.reorder' => 'Reorder testimonials',
      ),
      'Trust Items' => 
      array (
        'admin.cms.trust-items.view' => 'View trust items',
        'admin.cms.trust-items.create' => 'Create trust items',
        'admin.cms.trust-items.edit' => 'Edit trust items',
        'admin.cms.trust-items.delete' => 'Delete trust items',
        'admin.cms.trust-items.reorder' => 'Reorder trust items',
      ),
      'Menus and Footer' => 
      array (
        'admin.cms.menus.view' => 'View menus',
        'admin.cms.menus.edit' => 'Edit menus and menu items',
      ),
      'Site Settings' => 
      array (
        'admin.cms.site-settings.view' => 'View site settings',
        'admin.cms.site-settings.edit' => 'Edit site settings and footer details',
      ),
      'Media Library' => 
      array (
        'admin.media.view' => 'View and search media library',
        'admin.media.upload' => 'Upload media files',
        'admin.media.replace' => 'Replace media files',
        'admin.media.delete' => 'Delete media files',
        'admin.media.alt-text.edit' => 'Edit media alt text and captions',
        'admin.media.where-used.view' => 'View where media files are used',
      ),
      'Insurance' => 
      array (
        'admin.insurance.view' => 'View Insurance options',
        'admin.insurance.create' => 'Create Insurance options',
        'admin.insurance.edit' => 'Edit Insurance options',
        'admin.insurance.delete' => 'Delete Insurance options',
      ),
      'Room types' => 
      array (
        'admin.room_types.view' => 'View room types',
        'admin.room_types.create' => 'Create room types',
        'admin.room_types.edit' => 'Edit room types',
        'admin.room_types.delete' => 'Delete room types',
      ),
      'GST rates' => 
      array (
        'admin.gst_rates.view' => 'View GST rates',
        'admin.gst_rates.create' => 'Create GST rates',
        'admin.gst_rates.edit' => 'Edit GST rates',
        'admin.gst_rates.delete' => 'Delete GST rates',
      ),
      'Customize' => 
      array (
        'admin.customize.view' => 'View customize packages',
        'admin.customize.create' => 'Add and duplicate customize packages',
        'admin.customize.edit' => 'Edit packages and places (and show / hide them)',
        'admin.customize.delete' => 'Delete customize packages',
      ),
    ),
  ),
  'pricing' => 
  array (
    'currencies' => 
    array (
      'INR' => 
      array (
        'name' => 'Indian Rupee',
        'symbol' => '₹',
        'country' => 'India',
      ),
      'USD' => 
      array (
        'name' => 'US Dollar',
        'symbol' => '$',
        'country' => 'United States',
      ),
      'EUR' => 
      array (
        'name' => 'Euro',
        'symbol' => '€',
        'country' => 'Europe',
      ),
      'GBP' => 
      array (
        'name' => 'British Pound',
        'symbol' => '£',
        'country' => 'United Kingdom',
      ),
      'AUD' => 
      array (
        'name' => 'Australian Dollar',
        'symbol' => 'A$',
        'country' => 'Australia',
      ),
      'CAD' => 
      array (
        'name' => 'Canadian Dollar',
        'symbol' => 'C$',
        'country' => 'Canada',
      ),
      'SGD' => 
      array (
        'name' => 'Singapore Dollar',
        'symbol' => 'S$',
        'country' => 'Singapore',
      ),
      'AED' => 
      array (
        'name' => 'UAE Dirham',
        'symbol' => 'AED',
        'country' => 'United Arab Emirates',
      ),
    ),
    'default_currency' => 'USD',
    'rates_url' => 'https://api.frankfurter.dev/v1/latest',
    'rates_refresh_hours' => 12,
    'rates_timeout_seconds' => 8,
    'rates_old_after_days' => 3,
    'free_child_under_age' => 12,
    'free_children_per_adult' => 1,
    'room_toggle_min_adults' => 2,
  ),
  'queue' => 
  array (
    'default' => 'database',
    'connections' => 
    array (
      'sync' => 
      array (
        'driver' => 'sync',
      ),
      'database' => 
      array (
        'driver' => 'database',
        'connection' => NULL,
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
        'after_commit' => false,
      ),
      'beanstalkd' => 
      array (
        'driver' => 'beanstalkd',
        'host' => 'localhost',
        'queue' => 'default',
        'retry_after' => 90,
        'block_for' => 0,
        'after_commit' => false,
      ),
      'sqs' => 
      array (
        'driver' => 'sqs',
        'key' => '',
        'secret' => '',
        'prefix' => 'https://sqs.us-east-1.amazonaws.com/your-account-id',
        'queue' => 'default',
        'suffix' => NULL,
        'region' => 'us-east-1',
        'after_commit' => false,
      ),
      'redis' => 
      array (
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => 'default',
        'retry_after' => 90,
        'block_for' => NULL,
        'after_commit' => false,
      ),
      'deferred' => 
      array (
        'driver' => 'deferred',
      ),
      'failover' => 
      array (
        'driver' => 'failover',
        'connections' => 
        array (
          0 => 'database',
          1 => 'deferred',
        ),
      ),
      'background' => 
      array (
        'driver' => 'background',
      ),
    ),
    'batching' => 
    array (
      'database' => 'mysql',
      'table' => 'job_batches',
    ),
    'failed' => 
    array (
      'driver' => 'database-uuids',
      'database' => 'mysql',
      'table' => 'failed_jobs',
    ),
  ),
  'services' => 
  array (
    'postmark' => 
    array (
      'key' => NULL,
    ),
    'resend' => 
    array (
      'key' => NULL,
    ),
    'ses' => 
    array (
      'key' => '',
      'secret' => '',
      'region' => 'us-east-1',
    ),
    'slack' => 
    array (
      'notifications' => 
      array (
        'bot_user_oauth_token' => NULL,
        'channel' => NULL,
      ),
    ),
  ),
  'session' => 
  array (
    'driver' => 'database',
    'lifetime' => 120,
    'expire_on_close' => false,
    'encrypt' => false,
    'files' => 'C:\\wamp64\\www\\laravel\\luxybiz\\storage\\framework/sessions',
    'connection' => NULL,
    'table' => 'sessions',
    'store' => NULL,
    'lottery' => 
    array (
      0 => 2,
      1 => 100,
    ),
    'cookie' => 'laravel-session',
    'path' => '/',
    'domain' => NULL,
    'secure' => NULL,
    'http_only' => true,
    'same_site' => 'lax',
    'partitioned' => false,
  ),
  'livewire' => 
  array (
    'class_namespace' => 'App\\Livewire',
    'view_path' => 'C:\\wamp64\\www\\laravel\\luxybiz\\resources\\views/livewire',
    'layout' => 'components.layouts.app',
    'lazy_placeholder' => NULL,
    'temporary_file_upload' => 
    array (
      'disk' => NULL,
      'rules' => NULL,
      'directory' => NULL,
      'middleware' => NULL,
      'preview_mimes' => 
      array (
        0 => 'png',
        1 => 'gif',
        2 => 'bmp',
        3 => 'svg',
        4 => 'wav',
        5 => 'mp4',
        6 => 'mov',
        7 => 'avi',
        8 => 'wmv',
        9 => 'mp3',
        10 => 'm4a',
        11 => 'jpg',
        12 => 'jpeg',
        13 => 'mpga',
        14 => 'webp',
        15 => 'wma',
      ),
      'max_upload_time' => 5,
      'cleanup' => true,
    ),
    'render_on_redirect' => false,
    'legacy_model_binding' => false,
    'inject_assets' => true,
    'navigate' => 
    array (
      'show_progress_bar' => true,
      'progress_bar_color' => '#2299dd',
    ),
    'inject_morph_markers' => true,
    'smart_wire_keys' => false,
    'pagination_theme' => 'tailwind',
    'release_token' => 'a',
  ),
  'tinker' => 
  array (
    'commands' => 
    array (
    ),
    'alias' => 
    array (
    ),
    'dont_alias' => 
    array (
      0 => 'App\\Nova',
    ),
    'trust_project' => 'always',
  ),
);
