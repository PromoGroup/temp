<?php

namespace Drupal\regex_redirect;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\Language;
use Drupal\regex_redirect\Entity\RegexRedirect;
use Drupal\redirect\Exception\RedirectLoopException;
use Symfony\Component\HttpFoundation\RequestStack;
/*wt+*/	use Drupal\Core\Session\AccountInterface; //use Drupal\user\Entity\User;

/**
 * Class RegexRedirectRepository, based on the redirect module repository.
 *
 * @package Drupal\regex_redirect
 */
class RegexRedirectRepository {

  /**
   * Used to retrieve regex redirects.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The database service.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $connection;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The redirect source path.
   *
   * @var string
   */
  protected $sourcePath;

  /**
   * An array of matching redirect IDs to avoid recursion.
   *
   * @var array
   */
  protected $matchingRedirectIds = [];

  /**
   * A reference to the named capturing group retrieved from the regex.
   *
   * @var array
   */
  protected $namedGroupReference = [];

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;/*WT+*/

  /**
   * Constructs a RegexRedirectRequestSubscriber object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity manager service.
   * @param \Drupal\Core\Database\Connection $connection
   *   The database connection.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    Connection $connection,
    RequestStack $request_stack,
    ConfigFactoryInterface $config_factory
/*WT+*/ ,AccountInterface $current_user
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->connection = $connection;
    $this->requestStack = $request_stack;
    $this->configFactory = $config_factory;
/*WT+:__construct($current_user)*/ $this->wt = new \stdClass(); $this->wt->currentUser = $current_user;  //$this->wt->devS = 0;/*common $g*/
		//if(_isDev('ip',1))dump($this->currentUser); //if(_isDev('ip',1))dump("REQUEST_URI: {$_SERVER['REQUEST_URI']} this->wt->sourcePath: {$this->wt->sourcePath}");
  }

  /**
   * Gets a redirect for given path, query and language.
   *
   * The redirect contrib module uses configuration settings for queries,
   * this contrib module will always allow queries. Unlike the redirect
   * module, this function will not be basing queries on hashes since that
   * does not work for regex patterns.
   *
   * @param string $source_path
   *   The redirect source path.
   * @param string $language
   *   The language for which is the redirect.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect|null
   *   The matched redirect entity.
   *
   * @throws \Drupal\redirect\Exception\RedirectLoopException
   * @throws \Drupal\Core\TypedData\Exception\MissingDataException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
/*WTmod: disable language*/
  public function findMatchingRedirect($source_path/*, $language = Language::LANGCODE_NOT_SPECIFIED*/){/*<<<*/ //$g=0;//$this->wt->devS;
  																												//if(_isDev('ip',$g))dump('f.findMatchingRedirect');
/*-WT+: bug kabanchik.info/admin/reports/dblog twice*/ //if( str_starts_with($source_path , 'route') ){ return NULL; }
    $this->sourcePath = $source_path; //if(_isDev('ip',$g))dump("sourcePath: {$this->sourcePath}");

    // A regex match should only be retrieved when the current page
    // requires a redirect.
    if ($this->requiresRedirect() === FALSE) {
      return NULL;
    }
    /** @var \Drupal\regex_redirect\Entity\RegexRedirect|null $redirect */
    $redirect = $this->retrieveMatchingRedirect(); //if(_isDev('ip',$g))dump($redirect->getSourceValue());
    if ($redirect === NULL) {
      return NULL;
    }

    $this->replaceRegexWithActualUrl($redirect);

    // Find and return chained redirects recursively.
/*WTmod: disable language*/ /*WT+:disable findRedirectRecursively ifNot group `<>`*/if( str_contains($redirect->getSourceValue(), '<') )//dump('if');elsedump('else');
    //if ($recursive_redirect = $this->findRedirectRecursively($redirect, $language)) {
    if ($recursive_redirect = $this->findRedirectRecursively($redirect/*, $language*/)){/*<<<*/
      // Reset matching redirects.
      $this->matchingRedirectIds = [];
      return $recursive_redirect;
    }

    return $redirect;
  }

  /**
   * Finds redirects based on the source path.
   *
   * @param string $path
   *   The parsed source path.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect[]|null
   *   Array of redirect entities.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
  public function findBySourcePath($path) {
    $ids = $this->entityTypeManager->getStorage('regex_redirect')->getQuery()
      ->condition('regex_redirect_source.path', $path, 'LIKE')
      ->execute();

    if (empty($ids)) {
      return NULL;
    }

    /** @var \Drupal\regex_redirect\Entity\RegexRedirect[] $regex_redirects */
    $regex_redirects = $this->loadMultiple($ids);
    return $regex_redirects;
  }

  /**
   * Load redirect entity by id.
   *
   * @param int $redirect_id
   *   The redirect id.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect|null
   *   The regex redirect entity.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
  protected function load($redirect_id) {
    /** @var \Drupal\regex_redirect\Entity\RegexRedirect $regex_redirect */
    $regex_redirect = $this->entityTypeManager->getStorage('regex_redirect')->load($redirect_id);
/*-WT*/ //$this->redTitleWt = $regex_redirect->title->value; $this->redIdWt = $regex_redirect->rid->value;
    return $regex_redirect;
  }

  /**
   * Loads multiple redirect entities.
   *
   * @param array $redirect_ids
   *   Redirect ids to load.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect[]
   *   List of redirect entities.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
  protected function loadMultiple(array $redirect_ids = NULL) {
    /** @var \Drupal\regex_redirect\Entity\RegexRedirect[] $regex_redirects */
    $regex_redirects = $this->entityTypeManager->getStorage('regex_redirect')->loadMultiple($redirect_ids);
    return $regex_redirects;
  }

  /**
   * Helper function to find regex redirects.
   *
   * @param \Drupal\regex_redirect\Entity\RegexRedirect $redirect
   *   The redirect object.
   * @param string $language
   *   The language to use.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect|null
   *   The matched redirect entity.
   *
   * @throws \Drupal\redirect\Exception\RedirectLoopException
   * @throws \Drupal\Core\TypedData\Exception\MissingDataException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
/*WTmod: disable language*/
  //protected function findRedirectRecursively(RegexRedirect $redirect, $language) {
  protected function findRedirectRecursively(RegexRedirect $redirect/*, $language*/){/*<<<*///$g=$this->wt->devS;if(_isDev('ip',$g))dump("f.findRedirectRecursively");
    $uri = $redirect->getRedirectUrl();
    $base_url = $this->requestStack->getCurrentRequest()->getBaseUrl();
    $path = ltrim(substr($uri->toString(), strlen($base_url)), '/');

    // Named groups should be replaced in order to allow recursive redirects.
    foreach ($this->namedGroupReference as $key => $value) {
      $path = ltrim(preg_replace('/<' . $key . '>/', $value, $path), '/');
    }
/*WTmod: disable language*/
    return $this->findMatchingRedirect($path/*, $language*/); /*<<<*/
  }

  /**
   * Checks whether the current page needs to be redirected.
   *
   * @return bool
   *   Requires redirect.
   */
  protected function requiresRedirect() {
    $blacklisted_source_paths = $this->configFactory->get('regex_redirect.settings')->get('blacklisted_source_paths');
    foreach ($blacklisted_source_paths as $path) { //if(_isDev('ip',1)) drupal_set_message($path); //dump($path);
      if (strpos($this->sourcePath, ltrim($path, '/')) === 0) { //if(_isDev('ip',1)) drupal_set_message('return;');
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Retrieve the redirect matching the source path.
   *
   * @return \Drupal\regex_redirect\Entity\RegexRedirect|null
   *   The regex redirect.
   *
   * @throws \Drupal\redirect\Exception\RedirectLoopException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
  protected function retrieveMatchingRedirect() { //$g=$this->wt->devS; if(_isDev('ip',$g))dump("f.retrieveMatchingRedirect"/*."sourcePath:{$this->wt->sourcePath}"*/);
    // Load all regex redirects by source path. A direct query is used to
    // improve performance.
    /** @var \Drupal\regex_redirect\Entity\RegexRedirect[] $regex_redirects */
/*WTmod: filter not wtStatus=0*/
    $regex_redirects = $this->connection->query//('SELECT rid, regex_redirect_source FROM {regex_redirect}')->fetchAll();
/*WTmod.v1*/ //('SELECT r.rid, r.regex_redirect_source FROM {regex_redirect} r WHERE r.redirect_redirect__options NOT LIKE :condit', [':condit'=>'%\"wtStatus\";i:0;%'])
/*WT.v2 (skip below)*/	('SELECT rid, regex_redirect_source, redirect_redirect__options FROM {regex_redirect}')
				->fetchAll();
/*<<<*/ //if(_isDev('ip',$g))dump($regex_redirects); //return;
    if (empty($regex_redirects)) {
      return NULL;
    }

    // For each database entry, check whether there is a match with the source
    // path. There should not be too many entries in the database to avoid
    // performance issues. Unfortunately, checking via hashes is impossible
    // in combination with regular expressions.
    foreach ($regex_redirects as $regex_redirect) { //if(_isDev('ip',$g))dump(1,$regex_redirect);
/*WT+: .v2 custom condition wtOptionsBlob status roles */ //if(/*$regex_redirect->rid == 16*/ true)/*test*/
		if( $redirectOptionsWt = ($redirectOptionsWt = unserialize($regex_redirect->redirect_redirect__options)) ? $redirectOptionsWt['wt'] : false ){
			//if(_isDev('ip',$g))dump('if',$regex_redirect->rid,$redirectOptionsWt,$redirectOptionsWt['roles'],$this->wt->currentUser->getRoles());
			if(/*status0*/!($redirectOptionsWt['status']??/*notIsSet*/true) /*check StatusDisable or empty*/
					|| (/*isAnyRole*/$redirectOptionsWt['roles'] &&/*notCommonRole*/!array_intersect($this->wt->currentUser->getRoles(), $redirectOptionsWt['roles']) )
				){ /*if(_isDev('ip',$g))dump("{$regex_redirect->rid} continue");*/ CONTINUE; } //elseif(_isDev('ip',$g))dump('go');
		} //elseif(_isDev('ip',$g))dump('go.noconfig_wt_.');
/*<<<*/
      $path = $regex_redirect->regex_redirect_source;
      $delimiter = '/';
      $regex_path = $delimiter . $path . $delimiter; //if(_isDev('ip',$g))dump("{$regex_redirect->rid}) {$regex_path}");
//if(_isDev('ip',$g))dump($regex_redirect->rid); //if(_isDev('ip',$g))dump("{$regex_redirect->rid} continue2");
      // Nothing needs to be done except when a match has been found.
      // There will only be a single match due to validation on entity create.
      if (!$this->matchSourceWithRegexPattern($regex_path)) {
        continue;
      } //elseif(_isDev('ip',$g))dump('GO');

      $redirect_id = $regex_redirect->rid;
      $this->dealWithRedirectLoop($redirect_id);
      return $this->load($redirect_id);
    }

    return NULL;
  }

  /**
   * Checks whether we might be stuck in a redirect loop.
   *
   * @param int $redirect_id
   *   The redirect id.
   *
   * @throws \Drupal\redirect\Exception\RedirectLoopException
   */
  protected function dealWithRedirectLoop($redirect_id) {
    // Check if this is a loop.
    if (in_array($redirect_id, $this->matchingRedirectIds)) {
      throw new RedirectLoopException('/' . $this->sourcePath, $redirect_id);
    }

    $this->matchingRedirectIds[] = $redirect_id;
  }

  /**
   * Match the source url with the regex pattern.
   *
   * @param string $regex_path
   *   The regex pattern.
   *
   * @return bool
   *   Whether a match has been found.
   */
  protected function matchSourceWithRegexPattern($regex_path) { //$g= 0&&str_contains($regex_path, 'test')/*$this->wt->devS*/; //$this->wt->sourcePath = 'xxx.php';
  	//$sPath = preg_replace(['/^\/[a-z]{2}\//', '/^\//', '/\?.*/']/*first prefix,slash,query*/, '', $_SERVER['REQUEST_URI']);
  	//if(_isDev('ip',$g)){ dump("f.matchSourceWithRegexPattern regex_path:({$regex_path}) ({$this->sourcePath}) REQUEST_URI:({$_SERVER['REQUEST_URI']})"); }
    // Match the source url with the regex pattern of the database entry
    // and return the matches. The entire source path is matched via regex.
    // The u is needed to set a multibyte utf-8 preg_match regexp.
    // Some legacy urls have multibyte utf-8 characters in the url
    // that need to be interpreted and redirected.
/*WTmod: sourcePath not see `%` */ $cPathWithPercent = !str_contains($_SERVER['REQUEST_URI'], '%') ? $this->sourcePath
		: preg_replace(['/^\/[a-z]{2}\//', '/^\//', '/\?.*/']/*first prefix,slash,query*/, '', $_SERVER['REQUEST_URI']);
			//if(_isDev('ip',$g))dump("wtSubject:({$cPathWithPercent})");
	//$regex_match = preg_match($regex_path . 'u', $this->sourcePath, $matches);
	$regex_match = preg_match($regex_path . 'u', str_contains($cPathWithPercent, '%') ? $cPathWithPercent : $this->sourcePath, $matches);
/*<<<*/
		//if(_isDev('ip',$g))dump("this->sourcePath: {$this->sourcePath} REGEX_PATH:{$regex_path} this->wt->sourcePath: {$this->wt->sourcePath}",$matches);
/*WT+: pass $matches to watchdog*/ if($regex_match){ global $matchSourceWithRegexPattern_WtPregMatchResult;
		$matchSourceWithRegexPattern_WtPregMatchResult = ['regex_path' => $regex_path, 'sourcePath' => $this->sourcePath, 'matches' => $matches];
		//$this->wt->matchSourceWithRegexPattern_WtPregMatchResult = $matchSourceWithRegexPattern_WtPregMatchResult;
			//if(_isDev('ip',1)){ dump($this->wt->matchSourceWithRegexPattern_WtPregMatchResult); }
				/*\Drupal::logger('aTest')->log('debug', //"regex_match:({$regex_match}) sourcePath:{$this->sourcePath} matches:<pre>@matches</pre>",
					"({$regex_match}) {$this->sourcePath} matches:<pre>@matches</pre>", $variables = [ '@matches' => print_r($matches,true) ]);*/ }
/*<<<*/ //if(_isDev('ip',$g))dump($matches);

    if ($regex_match !== 1) {
      return FALSE;
    }

    // Retrieve the valid named captures.
    foreach ($matches as $key => $match) {
      if (is_numeric($key)) {
        continue;
      }
      $this->namedGroupReference[$key] = $match;
    }
    return TRUE;
  }

  /**
   * Replace the regex in the destination url with actual values.
   *
   * @param \Drupal\regex_redirect\Entity\RegexRedirect $redirect
   *   The redirect object.
   *
   * @throws \Drupal\Core\TypedData\Exception\MissingDataException
   */
  protected function replaceRegexWithActualUrl(RegexRedirect $redirect) {
    // Replaced all the named capture names in the redirect with the
    // matched values from the source.
    $redirect_regex_url = str_replace('base:', '', $redirect->getRedirectUrl()->toUriString()); //drupal_set_message('*'.$redirect_regex_url);
/*WT+*/ if( /*!str_contains($redirect_regex_url, '<front>') &&*/ str_contains($redirect_regex_url, '/<') )
    foreach ($this->namedGroupReference as $key => $value) { //dump('foreach',$key); //drupal_set_message('key: '.$key . ' value: '.$value);
      $pattern = '/<' . $key . '>/';
      $redirect_regex_url = preg_replace($pattern, $value, $redirect_regex_url);
    }
/*WTmod: lost\erase Options in Original*/  //dump(555,$redirect->getRedirectUrl()->getOptions()/*$this->get('redirect_redirect')->get(0)->getValue()['options']*/);
    //$redirect->setRedirect($redirect_regex_url);
    $redirect->setRedirect($redirect_regex_url, $options = $redirect->getRedirectUrl()->getOptions()); /*<<<*/
/*WTmod: replace <>; getOptions*/ //dump($redirect->getRedirectUrl()->toUriString());
	//$redirect->setRedirect($redirect_regex_url); /*<original*/ dump($redirect->getRedirectUrl()->toUriString());
	$redirect->setRedirect(str_replace('<>', '', $redirect_regex_url), $redirect->getRedirectUrl()->getOptions());
/*<<<*/ //dump($redirect->getRedirectUrl()->toUriString()); //dump($redirect->getRedirectUrl());

		if(FALSE){ /*OldWT*/
/* WT */ //drupal_set_message('*'.$redirect_regex_url); //return;
	$redirect_regex_url_wtNoRoute = str_ireplace('internal:', '', $redirect->redirect_redirect->uri);
		//drupal_set_message('*wtNoRoute: '.$redirect_regex_url_wtNoRoute);
	/* Simplenews problem with  redirect to '/newsletter/confirm/remove/'. $redirect_regex_url -> router*/
    	if(  strpos($redirect_regex_url, 'simplenews.newsletter_confirm_subscription') ) $redirect_regex_url = $redirect_regex_url_wtNoRoute;
	/*WT langPrefDestination*/
		$langCode = \Drupal::languageManager()->getCurrentLanguage()->getId(); //drupal_set_message('LC: '.$language_code);
		$langPrefixesArr = \Drupal::config('language.negotiation')->get('url.prefixes');
		//$langPrefixesArr['en'] = 'ru'; //dump($langPrefixesArr); exit;
		$langPrefix = '/'.$langPrefixesArr[$langCode]; //($langPrefixesArr[$langCode]) ? '/'.$langPrefixesArr[$langCode] : '/ru';
			//drupal_set_message('langCode: '.$langCode . ' lPrefix:  '.$langPrefix);
	/*if lPrefix in destination*/
	if( strpos($redirect_regex_url, '<') == 2 && in_array( substr($redirect_regex_url, 0, 2), $langPrefixesArr) ) {
											//&& array_key_exists( substr($redirect_regex_url, 0, 2), $langPrefixesArr )
		$langPrefDestination = '/' . substr($redirect_regex_url, 0 , 2); //drupal_set_message('langDestination: '.$langPrefDestination);
	}

	/*cut ['<>','<del>', '<front>']*/
	if( strpos($redirect_regex_url, 'route') === FALSE ) $redirect_regex_url = str_ireplace(['<>','<del>', '<front>'], '', $redirect_regex_url);

	/*from original*/
    foreach ($this->namedGroupReference as $key => $value) { //drupal_set_message('key: '.$key . ' value: '.$value);
      $pattern = '/<' . $key . '>/';
      $redirect_regex_url = preg_replace($pattern, $value, $redirect_regex_url);      
    } //drupal_set_message('***'.$redirect_regex_url);
	
	/*wtWatchdog*/ //wtWatchdog($redirect_regex_url, $redirect_path = $redirect_regex_url);
		$message = \Drupal::request()->getpathInfo() . " → {$redirect_regex_url} ({$this->redIdWt}.{$this->redTitleWt})";
			//drupal_set_message('wtWatchdog message: '.$message);
		\Drupal::logger('redirect_regex')->notice($message);//info($message) notice
    
    if(isset($langPrefDestination)) { //drupal_set_message('langPrefDestination');
    	$redirectWt = $langPrefDestination . $redirect_regex_url;
    	$redirect = new \Symfony\Component\HttpFoundation\RedirectResponse($redirect_path); $redirect->send(); exit;		
	}
    $redirect->setRedirect($redirect_regex_url);
  }
		}/*<<< OldWT*///if(FALSE)
}
return;
	/*wtWatchdog*/
	function wtWatchdog($redirect_regex_url, $redirect_path) { //drupal_set_message('wtWatchdog');
		//$wtHttpHost = \Drupal::request()->getSchemeAndHttpHost(); //print_r($path);
		$message = /*$wtHttpHost .*/ \Drupal::request()->getpathInfo() . ' → ' . $redirect_path; /*→⇒*/
			//drupal_set_message('wtWatchdog message: '.$message);
		\Drupal::logger('redirect_regex')->notice($message);//info($message) notice
	}