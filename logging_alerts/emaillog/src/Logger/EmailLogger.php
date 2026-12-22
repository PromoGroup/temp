<?php

namespace Drupal\emaillog\Logger;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Logger\LogMessageParserInterface;
use Drupal\Core\Logger\RfcLoggerTrait;
use Psr\Log\LoggerInterface;

/**
 * Logger class for emaillog module.
 */
class EmailLogger implements LoggerInterface {
  use RfcLoggerTrait;

  /**
   * A configuration object containin syslog settings.
   *
   * @var \Drupal\Core\Config\Config
   */
  protected $config;

  /**
   * The message's placeholders parser.
   *
   * @var \Drupal\Core\Logger\LogMessageParserInterface
   */
  protected $parser;

  /**
   * Stores whether there is a system logger connection opened or not.
   *
   * @var bool
   */
  protected $connectionOpened = FALSE;

  /**
   * Constructs a SysLog object.
   *
   * @param \Drupal\Core\Config\ConfigFactory $config_factory
   *   The configuration factory object.
   * @param \Drupal\Core\Logger\LogMessageParserInterface $parser
   *   The parser to use when extracting message variables.
   */
  public function __construct(ConfigFactory $config_factory, LogMessageParserInterface $parser) {
    $this->config = $config_factory->get('emaillog.settings');
    $this->parser = $parser;
/*WTpatchOwn: Error: _emaillog_get_debug_info_callbacks*/ $this->emaillog_get_debug_info_callbacks = _emaillog_get_debug_info_callbacks();
  }

  /**
   * {@inheritdoc}
   */
  public function log($level, $message, array $context = []): void { //$g=0; if(_isDev('ip',$g)) dump($this->config->get());

/*WT+: wt_module_enable, wt_exclude_message, add to 'IP Address:' dnslytics+gethostbyaddr */
	/* off on uninstall */ if(PHP_SAPI === 'cli' || \Drupal::request()->getPathInfo() === '/admin/modules/uninstall/confirm') RETURN;
	$configWt = $this->config->get(); /*getAsArray*/ //if(_isDev(1)) dump($configWt);
	/*wt_module_enable check enable\disable*/ if( !($configWt['wt_module_enable']??NULL) ) RETURN;
	/* wt_exclude_uid check */
		if( ($configWtExcludeUIDs = $configWt['wt_exclude_uid']) && in_array(\Drupal::currentUser()->id(), $configWtExcludeUIDs) ) RETURN;
	/*exclude Channels check | search pattern(type,channel) in subject(wt_exclude_channel as array) */
		if( $configWtExcludeChannels = $configWt['wt_exclude_channel'] /*$configWtExcludeChannels = $this->config->get('wt_exclude_channel')*/
			){ // /*&& str_contains($configWtExcludeChannels,$context['channel'])*/ ){ //RETURN; 
			//$severityLevelString = strtolower( \Drupal\Core\Logger\RfcLogLevel::getLevels()[$level/*1/2/3*/]->getUntranslatedString() );
			$logMessage = ['type' => $context['channel'], 'severity' =>
				strtolower(\Drupal\Core\Logger\RfcLogLevel::getLevels()[$level/*1/2/3*/]->getUntranslatedString())/*$severityLevelString*/ ];
			/*preg_grep*/ /* create subjectArray*/ $configWtExcludeChannels = array_map('trim', explode(',', $configWtExcludeChannels) );
				/* create pattern*/	$logMessage = array_map('preg_quote', $logMessage);
									$pattern = "^({$logMessage['type']}|{$logMessage['type']}\|{$logMessage['severity']})$";
										//if(_isDev('ip',g))dump($logMessage, $pattern, $configWtExcludeChannels);
			if( /*$check*/ preg_grep( "/{$pattern}/", $configWtExcludeChannels) ){ /*if(_isDev('ip',$g))dump('if.preg_grep.RETURN');*/ RETURN;
			} //else if(_isDev('ip',$g))dump('else.preg_grep.go'); //if(_isDev('q',$g)) dump('----'); return;
		} //if(_isDev('q',1)) dump($this->config->get('wt_exclude_message'),$this->config);
	/*wt_exclude_message check*/
	if( $configWtPatternExcludeInMessage = $configWt['wt_exclude_message']/*$configWtPatternExcludeInMessage = $this->config->get('wt_exclude_message')*/ ){
		/*wt_exclude_message*///if(_isDev('q',$g)) dump('aaa.elseif.wt_exclude_message');
		//if(_isDev('q',1)) dump('elseif configWtPatternExcludeInMessage:',$configWtPatternExcludeInMessage);
		/* $context array with backreferences. Leave in context only userfull values*/ //if(_isDev('q',$g)) dump($message,$context);
			$contexBackreferenceVals = array_filter($context, function($key) { return preg_match('/^%|@/', $key); }, ARRAY_FILTER_USE_KEY);
			//if(_isDev('ip',$g)) /*dump*/debug('contexBackreferenceVals',$contexBackreferenceVals/*,array_flip($contexBackreferenceVals)*/);
			//$contexBackreferenceKeys = array_flip($contexBackreferenceVals); dump(2,$contexBackreferenceKeys,$contexBackreferenceVals);
		/*Create 2 arrays contexBackreferenceKeys,contexBackreferenceVals (from $context) for replace backreference args in message*/ //dump(1,$message,$contextWt); }
		/*Create full message $messageWt where Backreference was Replaced. contexBackreference from contexBackreference */
	if(false){$messageWt = //str_replace(/*$contexBackreferenceKeys*/array_flip($contexBackreferenceVals), $contexBackreferenceVals, $message);
						empty($contexBackreferenceVals) ? $message /*Warning: array_flip(): Can only flip STRING and INTEGER values*/
														: str_replace(
								//array_flip($contexBackreferenceVals)/*Warning: array_flip(): Can only flip STRING and INTEGER values!*/
								(!empty($contexBackreferenceVals) ? array_flip($contexBackreferenceVals) : '')
															, $contexBackreferenceVals, $message); //if(_isDev('ip',1))dump($messageWt);
			}
	/*v.2*/ //\Drupal::logger('aTest')->log('debug', $message = gettype($contexBackreferenceVals). " | contexBackreferenceVals: <pre>@contexBackreferenceVals</pre>",
			//	$variables = [ '@contexBackreferenceVals' => print_r($contexBackreferenceVals??'--',true) ]);
		$contexBackreferenceVals = array_filter($contexBackreferenceVals, function($value) { return is_string($value); } );
			if( empty($contexBackreferenceVals) ) $messageWt = $message;
			elseif( is_array($contexBackreferenceVals) && !empty($contexBackreferenceVals) && !is_array(current($contexBackreferenceVals)) )
				$messageWt = str_replace(
					array_flip($contexBackreferenceVals),
						$contexBackreferenceVals, $message);
			else $messageWt = 'emailLoggerWT';

			//if(_isDev('q',$g)) dump('messageWt',$messageWt);
		/*STOP if match configWtPatternExcludeInMessage in $messageWt*/ if( preg_match("/{$configWtPatternExcludeInMessage}/i", $messageWt) ){
				/*if(_isDev('q',$g)) dump('Stop');*/ RETURN; } //if(_isDev('q',$g)) dump('Go');
	} /*elseif(_isDev('q',$g)) dump('aaa.else');*/ //RETURN; /*ifTest*/

	/* Add $context['wt'] variables for pass its to emaillog.html.twig through $context/variables */
		static $equalAdminIP; $equalAdminIP = $equalAdminIP ?? (function_exists('_equalAdminIP') ? _equalAdminIP() : false);
			$context['wt']['equalAdminIP'] = $equalAdminIP;
		if(!$equalAdminIP){
			static $getHostByAddr; $getHostByAddr = $getHostByAddr
																	?? (function_exists('_getHostByAddr') ?_getHostByAddr($context['ip'], 'full') : '');
				$context['wt']['getHostByAddr'] = $getHostByAddr;
			static $smartIp;
				if(!isset($smartIp)){ $smartIp = function_exists('_equalAdminIP') ? wtGetSmartIp() : [];
					$smartIp = ( !empty($smartIp['country']) ? str_replace('United States', 'US', $smartIp['country']) : '' )
						. ( !empty($smartIp['city']) ? "/{$smartIp['city']}" : '' );
				} $context['wt']['smartIp'] = $smartIp;
		}
		if(FALSE){
		static $fExist; $fExist = $fExist ?? ['_equalAdminIP' => function_exists('_equalAdminIP'),
									'_getHostByAddr' => function_exists('_getHostByAddr'), 'wtGetSmartIp' => function_exists('_equalAdminIP'), ];
		if( $fExist['_getHostByAddr'] /*&& !_equalAdminIP()*/ ){ $smartIp = $fExist['wtGetSmartIp'] ? wtGetSmartIp() : [];
			//$context['wtGetSmartIp'] = $smartIp;
			$context['ip'] = "https://search.dnslytics.com/ip/{$context['ip']}"
				. ($smartIp ? " (" . ($smartIp['country'] ? str_replace('United States', 'US', $smartIp['country']) : '') /*.'A'*/
					. (isset($smartIp['city']) ? "/{$smartIp['city']}" : '') . ")" : '')
				. ($fExist['_getHostByAddr'] && ($getHostByAddr = _getHostByAddr($context['ip'], 'full'))
					? "\ngetHostByAddr: {$getHostByAddr}" : '')
				//. ($fExist['_getHostByAddr'] && ($getHostByAddr = _getHostByAddr($context['ip'],'full')) ? " ({$getHostByAddr})" : '')
					;
				//$context['wt']['getHostByAddr'] = $getHostByAddr ?? '';
		} }//ifFalse

	if(FALSE){/*do v.4*/
	/*Get WtSettings-notEmpty*/
	/*v.1*/ /*foreach(['wt_exclude_subject', 'wt_exclude_message', 'wt_exclude_uid', 'wt_exclude_ip'] as $key) {
				static $wt_exclude = []; if( $this->config->get($key) ) $wt_exclude[$key] = $this->config->get($key); } dump($wt_exclude); return;*/
	/*v.2*/	$configArrWtExclude = array_filter( /*Get only wt_ from config*/ /*strpos($key, 'wt_') !== FALSE PHP<8*/
							/*get keys wt_*/ array_filter($this->config->get(), function($key) {
												return strpos($key, 'wt_') === 0/*PHP7*/ /*str_starts_with($key, 'wt_')*//*PHP8*/; }, ARRAY_FILTER_USE_KEY)
							/*del empty*/										, 'strlen'); //dump($configArrWtExclude); //dump( $wt_exclude );
	if( !empty($configArrWtExclude) ) { dump(1,$configArrWtExclude);
		//$wt_exclude_message = str_replace(['/', ''], '\/', $wt_exclude_message); //dump($wt_exclude_message);
		/*add backreference*/	//array_walk($wt_exclude, function (&$value, $key) { return $value = str_replace('/', '\/', $value); });
								//dump(array_map('preg_quote', $configArrWtExclude));
								$configArrWtExclude = str_replace(['\|','/'], ['|', '\/'], array_map('preg_quote', $configArrWtExclude) ); dump(2,$configArrWtExclude);
		/* Compare WtExclude and $context. Stop if equals */
			foreach($configArrWtExclude as $key => $value) { $key = str_replace('wt_exclude_', '', $key); /* ip,uid */ //dump("k: {$key} v:{$value}");
				if( isset( $context[$key]) ) if( preg_match("/{$value}/", $context[$key]) ) RETURN; //dump("return: {$key}");
			}
		/* Check Message(body). Add Message to $configArrWtExclude */ //dump($configArrWtExclude);
			if( isset($configArrWtExclude['wt_exclude_message']) ) {
				/*v.3*/ $contextWt = $context; //dump($contextWt,$message);
						array_walk($contextWt, function (&$value, $key) { return $value = (preg_match('/^(%|@)/', $key)) ? $key : ''; }); //dump($contextWt);
						//dump($contextWt); dump($context); dump($message); //return;
						$messageWt = str_replace($contextWt, $context, $message); dump(3,$contextWt,$message);
							//dump($messageWt);
				/*v.2*/ //$contextWt = array_filter( $contex, function($key){ return preg_match('/^(%|@)/', $key); }, ARRAY_FILTER_USE_BOTH); //dump($contextWt);
				/*v.1*/ //$messageWt = $message; foreach($context as $key => $value)
						//	if(preg_match('/^(%|@)/', $key)) { /*dump("k:{$key}");*/ $messageWt = str_replace($key, $value, $messageWt); }
				/* Check config:wt_exclude_message in message-body. Stop if equals */ //dump($configArrWtExclude['wt_exclude_message']);
				 	if( preg_match("/{$configArrWtExclude['wt_exclude_message']}/i", $messageWt) ){ dump('retM'); RETURN; } else dump('Go');
			}
		/*WT+: Add IP-info */ //$ip = filter_var($context['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
			//if( $ip = $context['ip'] ) { //$ip = '66.102.8.116'; dump($ip); dump( gethostbyaddr($ip) );
				//$context['@gethostbyaddr'] = 'gethostbyaddr'; $message = "{$message} | @gethostbyaddr";
				//$context['%gethostbyaddr'] = "https://dnslytics.com/ip/{$ip}: " . gethostbyaddr($ip); $message = "{$message} \n%gethostbyaddr";
			//	$context['ip'] = /*$context['ip'] .*/ (gethostbyaddr($ip) != $ip) ? gethostbyaddr($ip) : '' . " www.dnslytics.com/ip/{$ip}";
			//} //dump($context); dump($message);
			$context['ip'] = ( $ip = $context['ip'] ) ? "www.dnslytics.com/ip/{$ip} " . gethostbyaddr($ip) : "{$ip}";
	}	
	}//if(FALSE){/*do v.4*/
/* WT+:<<<*/

    // Do stuff.
    $language = \Drupal::languageManager()->getCurrentLanguage()->getId();

    // Send email only if there is an email address.
    // Otherwise the message is ignored by this module.
/*WTmod: wt_email_common*/ //if(_isDev('q',1))dump(777,$configWt);
    //if (!$to = $this->config->get('emaillog_' . $level)) {
    if ( //!$to = $this->config->get('emaillog_' . $level) ? $this->config->get('emaillog_' . $level) : $this->config->get('wt_email_common')
    		!$to = $configWt['emaillog_' . $level] ?: $configWt['wt_email_common']
    	){ /*<<<*/
      return;
    }

    // Assume that current message is not a repetition.
    $message_count = 1;

    // Check if main email repetition restricting options are set.
    // It's enough to check only emaillog_max_similar_emails variable,
    // as setting it requires emaillog_max_similarity_level to be set as well.
    // Saving few unnecessary database queries this way if it's not set.
    $max_similar_emails = $this->config->get('emaillog_max_similar_emails');
    if ($max_similar_emails) {
      $max_similarity_level = $this->config->get('emaillog_max_similarity_level');

      // Get previously sent message data
      // and compare its content with current one.
      $last_message = \Drupal::state()->get('emaillog.settings.emaillog_last_message');

      $max_length = isset($last_message['message']) ? max(strlen($message), strlen($last_message['message'])) : strlen($message);
      $similarity = 0;
      if ($max_length > 0) {
        similar_text($message, $last_message['message'], $similarity);
        $similarity /= 100;
      }

      // If similarity level is higher than allowed in module configuration,
      // and if maximum number of similar messages to sent was reached,
      // stop execution and return - no email should be sent in such case.
      if ($similarity > $max_similarity_level) {
        if ($last_message['count'] >= $max_similar_emails) {
          // Also make sure that those similar emails are consecutive,
          // ie. were sent during a specific period of time (if defined).
          $max_consecutive_timespan = $this->config->get('emaillog_max_consecutive_timespan');
          if (!$max_consecutive_timespan || $last_message['time'] >= time() - $max_consecutive_timespan * 60) {
            // No email should be sent - stop function execution.
            return;
          }
          // Reset last message count
          // if max consecutive time has already passed.
          $last_message['count'] = 0;
        }
        // Email should and will be sent, so increase counter for this message.
        $message_count = ++$last_message['count'];
      }
    }

    // Add additional debug info
    // (PHP predefined variables, debug backtrace etc.)
    $log['debug_info'] = [];
    $debug_info_settings = $this->config->get('emaillog_debug_info');
/*WTpatchOwn: Error: _emaillog_get_debug_info_callbacks (in emaillog.module)*/ //$dev = ($_SERVER['REMOTE_ADDR'] == '188.163.115.83') ? true : false;
    //foreach (_emaillog_get_debug_info_callbacks() as $debug_info_key => $debug_info_callback) {
    foreach ( $this->emaillog_get_debug_info_callbacks as $debug_info_key => $debug_info_callback) { /*<<<*/
      if (isset($debug_info_settings[$level][$debug_info_key]) && $debug_info_settings[$level][$debug_info_key]) {
        eval('$log[\'debug_info\'][\'' . $debug_info_callback . '\'] = ' . $debug_info_callback . ';');
      }
    }
    \Drupal::moduleHandler()->alter('emaillog_debug_info', $log['debug_info']);

    // Make sure that $log['variables'] is always an array to avoid
    // errors like in issue http://drupal.org/node/1325938
    // Send email alert.
    $site_mail = \Drupal::config('system.site')->get('mail_notification');
    // If the custom site notification email has not been set, we use the site
    // default for this.
    if (empty($site_mail)) {
      $site_mail = \Drupal::config('system.site')->get('mail');
    }
    if (empty($site_mail)) {
      $site_mail = ini_get('sendmail_from');
    }

    $params = [
      'message' => $message,
      'severity' => $level,
      'variables' => $context,
      'debug_info' => $log['debug_info'],
    ];

    \Drupal::service('plugin.manager.mail')->mail('emaillog', 'alert', $to, $language, $params, $site_mail);
    // Update email repetition restricting variables if needed.
    if ($max_similar_emails) {
      $last_message = [
        'message' => $message,
        'time'    => time(),
        'count'   => $message_count,
      ];
      \Drupal::state()->set('emaillog.settings.emaillog_last_message', $last_message);
    }
  }

}
