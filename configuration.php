<?php
class JConfig {
	public $offline = false;
	public $offline_message = 'This site is down for maintenance.<br>Please check back again soon.';
	public $display_offline_message = 1;
	public $offline_image = '';
	public $sitename = 'Joomla Distro';
	public $editor = 'tinymce';
	public $captcha = '0';
	public $list_limit = 20;
	public $access = 1;
	public $frontediting = 1;
	public $debug = false;
	public $debug_lang = false;
	public $debug_lang_const = true;
	public $dbtype = 'mysql';
	public $host = '';
	public $user = '';
	public $password = '';
	public $db = '';
	public $dbprefix = 'joomla_';
	public $dbencryption = 0;
	public $dbsslverifyservercert = false;
	public $dbsslkey = '';
	public $dbsslcert = '';
	public $dbsslca = '';
	public $dbsslcipher = '';
	public $force_ssl = 0;
	public $live_site = '';
	public $secret = 'yIkPe50vfCpS0BWJ';
	public $gzip = false;
	public $error_reporting = 'default';
	public $helpurl = 'https://help.joomla.org/proxy?keyref=Help{major}{minor}:{keyref}&lang={langcode}';
	public $offset = 'UTC';
	public $cors = false;
	public $cors_allow_origin = '*';
	public $cors_allow_methods = '';
	public $cors_allow_headers = 'Content-Type,X-Joomla-Token';
	public $mailonline = true;
	public $mailer = 'mail';
	public $mailfrom = 'admin@skvare.com';
	public $fromname = 'Joomla Distro';
	public $sendmail = '/usr/sbin/sendmail';
	public $smtpauth = false;
	public $smtpuser = '';
	public $smtppass = '';
	public $smtphost = 'localhost';
	public $smtpsecure = 'none';
	public $smtpport = 25;
	public $caching = 0;
	public $cache_handler = 'file';
	public $cachetime = 15;
	public $cache_platformprefix = false;
        public $redis_server_host = '';
        public $redis_server_port = '';
        public $redis_server_auth = '';
        public $session_redis_persist = 1;
	public $session_redis_server_host = '';
	public $session_redis_server_port = 6379;
	public $session_redis_server_auth = '';
	public $session_redis_server_db = 0;
	public $MetaDesc = '';
	public $MetaAuthor = true;
	public $MetaVersion = false;
	public $robots = '';
	public $sef = true;
	public $sef_rewrite = false;
	public $sef_suffix = false;
	public $unicodeslugs = false;
	public $feed_limit = 10;
	public $feed_email = 'none';
	public $log_path = '';
	public $tmp_path = '';
	public $lifetime = 15;
	public $session_handler = 'database';
	public $shared_session = false;
	public $session_metadata = true;

       public function __construct() {
           require_once(__DIR__ . '/vendor/autoload.php');

           // Included the .env file
           if (file_exists(__DIR__.'/.env')) {
           // @TODO https://github.com/symfony/symfony/issues/35388
               (new \Symfony\Component\Dotenv\Dotenv())->usePutenv(true)->bootEnv(__DIR__.'/.env');
           }
           $config = new \Platformsh\ConfigReader\Config();

           if ($config->isValidPlatform() && getenv('IS_DDEV_PROJECT') != 'true') {
               $this->log_path = '/app' . '/administrator/logs';
               $this->tmp_path = '/app' . '/tmp';

               if ($config->hasRelationship('database')) {
                   // Get the database credentials
                   $credentials = $config->credentials('database');
                   $this->db = $credentials['path'];
                   $this->user = $credentials['username'];
                   $this->password =  $credentials['password'];
                   $this->host = $credentials['host'];
               }
               
               if ($config->hasRelationship('redis')) {
                 $redis = $config->credentials('redis');
                 $this->caching = 1;
                 $this->cache_handler = 'redis';

                 $this->redis_server_host = $redis['host'];
                 $this->session_redis_server_host = $redis['host'];

                 $this->redis_server_port = $redis['port'];
                 $this->session_redis_server_port = $redis['port'];

                 if (!empty($redis['password'])) {
                   $this->redis_server_auth = $redis['password'];
                   $this->session_redis_server_auth = $redis['password'];
                 }
               }

           }
           else {
               if (isset($_ENV['REPO_ROOT'])) {
                   $this->log_path = $_ENV['REPO_ROOT'] . '/administrator/logs';
                   $this->tmp_path = $_ENV['REPO_ROOT'] . '/tmp';
               }
               if (isset($_ENV['JOOMLA_DB'])) {
                   $this->db = $_ENV['JOOMLA_DB'];
               }
               if (isset($_ENV['JOOMLA_DB_USER'])) {
                   $this->user = $_ENV['JOOMLA_DB_USER'];
               }
               if (isset($_ENV['JOOMLA_DB_PASS'])) {
                   $this->password = $_ENV['JOOMLA_DB_PASS'];
               }
               if (isset($_ENV['JOOMLA_DB_HOST'])) {
                   $this->host = $_ENV['JOOMLA_DB_HOST'];
               }
 
           }
           if (!empty($_ENV['JOOMLA_DEBUG']) && $_ENV['JOOMLA_DEBUG'] == 'On') {
               $this->debug = true;
               $this->error_reporting = 'default';
           }
           else {
               $this->debug = false;
               $this->error_reporting = 'none';
           }
      }
}
