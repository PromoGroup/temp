<?php

namespace Drupal\regex_redirect\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\PathProcessor\InboundPathProcessorInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;
use Drupal\regex_redirect\RegexRedirectRepository;
use Drupal\redirect\Exception\RedirectLoopException;
use Drupal\redirect\RedirectChecker;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Component\Routing\RequestContext;

/**
 * Regex redirect subscriber for controller requests.
 */
class RegexRedirectRequestSubscriber implements EventSubscriberInterface {

  /**
   * RegexRedirectRepository object.
   *
   * @var \Drupal\regex_redirect\RegexRedirectRepository
   */
  protected $regexRedirectRepository;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * RedirectChecker object.
   *
   * @var \Drupal\redirect\RedirectChecker
   */
  protected $redirectChecker;

  /**
   * The request context.
   *
   * @var \Symfony\Component\Routing\RequestContext
   */
  protected $context;

  /**
   * A path processor manager for resolving the system path.
   *
   * @var \Drupal\Core\PathProcessor\InboundPathProcessorInterface
   */
  protected $pathProcessor;

  /**
   * Constructs a RegexRedirectRequestSubscriber object.
   *
   * @param \Drupal\regex_redirect\RegexRedirectRepository $regex_redirect_repository
   *   The redirect entity repository.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager service.
   * @param \Drupal\redirect\RedirectChecker $redirect_checker
   *   The redirect checker service.
   * @param \Symfony\Component\Routing\RequestContext $context
   *   Request context.
   * @param \Drupal\Core\PathProcessor\InboundPathProcessorInterface $path_processor
   *   Path processor.
   */
  public function __construct(
    RegexRedirectRepository $regex_redirect_repository,
    LanguageManagerInterface $language_manager,
    RedirectChecker $redirect_checker,
    RequestContext $context,
    InboundPathProcessorInterface $path_processor
  ) {
    $this->regexRedirectRepository = $regex_redirect_repository;
    $this->languageManager = $language_manager;
    $this->redirectChecker = $redirect_checker;
    $this->context = $context;
    $this->pathProcessor = $path_processor;
  }

  /**
   * Handles the redirect if any found.
   *
   * @param \Symfony\Component\HttpKernel\Event\GetResponseEvent $event
   *   The event to process.
   *
   * @throws \Drupal\redirect\Exception\RedirectLoopException
   * @throws \Drupal\Core\TypedData\Exception\MissingDataException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   */
  public function onKernelRequestCheckRegexRedirect(GetResponseEvent $event) {  //$g=1; if(_isDev('ip',$g))dump('onKernelRequestCheckRegexRedirect');
    // Get a clone of the request. During inbound processing the request
    // can be altered. Allowing this here can lead to unexpected behavior.
    // For example the path_processor.files inbound processor provided by
    // the system module alters both the path and the request; only the
    // changes to the request will be propagated, while the change to the
    // path will be lost.
    $request = clone $event->getRequest();

    if (!$this->redirectChecker->canRedirect($request)) {
      return;
    }

    // Do the inbound processing so that for example language prefixes are
    // removed.
    $path = $this->pathProcessor->processInbound($request->getPathInfo(), $request);
    $path = ltrim($path, '/');

    $this->context->fromRequest($request);

    try {
      /** @var \Drupal\regex_redirect\Entity\RegexRedirect $redirect */
/*WTmod: disable language*/
      $redirect = $this->regexRedirectRepository->findMatchingRedirect($path/*, $this->languageManager->getCurrentLanguage()->getId()*/); /*<<<*/
      //if($dev) dump('try',$redirect);
    }
    catch (RedirectLoopException $e) {
      // This uses the RedirectLoopException in a similar fashion to the
      // redirect contrib module.
      $response = new Response();
      $response->setStatusCode(503);
      $response->setContent('Service unavailable');
      $event->setResponse($response);
      return;
    }

    if ($redirect !== NULL) {

if(false){ /*WT+: custom condition wtOptionsBlob status roles */ /*moved to /src/RegexRedirectRepository.php*/
	$redirectArr = array_map(function($value){ return $value[0]['value']??$value[0]['target_id']??$value[0]['path']??$value[0]??''; }, $redirect->toArray());
	//$cond1 = (isset($url->getOptions()['wtStatus']) && $url->getOptions()['wtStatus'] == 0); /*moved to wtStatus DBselect filter retrieveMatchingRedirect()*/
	//$wtOptionsBlob = $url->getOptions()['wt']; if(_isDev('ip',1)) dump($wtOptionsBlob);
	//$cond2 = (!empty($url->getOptions()['wtRoles']) && !array_intersect(\Drupal::currentUser()->getRoles(), $url->getOptions()['wtRoles']) );
	//$cond_v2 = (!empty($wtOptionsBlob['roles']) && !array_intersect(\Drupal::currentUser()->getRoles(), $wtOptionsBlob['roles']) );
		//dump($cond1,$cond2, ($cond1 || $cond2)); //dump(false && false);
	if( /*$cond1 ||*/ /*$cond2*/ //(isset($url->getOptions()['wtStatus']) && $url->getOptions()['wtStatus'] == 0) /*$url->getOptions()['wtStatus'] === 0*/
		/*array_intersect(\Drupal::currentUser()->getRoles(), $url->getOptions()['wtRoles'])*/
/*v.2*/	!($wtOptionsBlob = /*$url->getOptions()['wt']*/$redirectArr['redirect_redirect']['options']['wt'] ?? false)
		|| (!empty($wtOptionsBlob['roles']) && !array_intersect(\Drupal::currentUser()->getRoles(), $wtOptionsBlob['roles']) ) 
		|| !($wtOptionsBlob['status'] ?? true) ){ RETURN;
	} //if(_isDev('ip',1)){ dump('GO'); return; }
}/*<<< custom condition wtOptionsBlob*/ //if(_isDev('ip',1)){ dump($redirect->get('redirect_redirect')->get(0),$redirect); }

      $url = $redirect->getRedirectUrl(); //if(_isDev('ip',1))dump(/*$url->toString()*/$url->getOptions()['wt']); //return;
/*WT+*/ $wtOptions = $url->getOptions()['wt']??null;
		//if(_isDev('ip',1))dump($wtOptions,$wtOptions['watchdog'],$url, $redirect->get('title')->/*getValue()*/value ,$redirect->toArray(),$redirect);
      if (!$url->isRouted()) {
        $uri = str_replace('base:route:', 'route:', $url->getUri());
        $url = Url::fromUri($uri);
      } //if(_isDev('ip',1)){ dump($url, $url->setAbsolute(false)->toString()/*, $url->getInfo()*/ ); return; }

/*WT+: custom watchdog*/
		if( /*$wtOptionsBlob*/$wtOptions['watchdog'] ?? false ){ global $matchSourceWithRegexPattern_WtPregMatchResult;
			$message = /*v.1*/ /*\Drupal::request()->getpathInfo() . ' → ' // &rarr; &#8594;
				//. (str_contains($url->toString(), 'front') ? '&lt;front&gt;' : $url->toString()) //drupal_set_message($message);
					. str_replace(['route:', 'site_verify.'], '', \Drupal\Component\Utility\Html::escape(urldecode($url->toString())) )*/
			/*v.2*/	/*"to " . */ $url->setAbsolute(false)->toString() //($redirectArr['redirect_redirect']['uri'] ?? '')
					. /*" from "*/' &larr; '. \Drupal::request()->getpathInfo()
					. " \nrule:" .(/*$redirectArr['rid']*//*$redirect->get('rid')->value*/$redirect->id() ?? '') //
					."`" ./*because <front>*/htmlentities( /*$redirectArr['title']*/ $redirect->get('title')->value ?? '' )
					. "` PregMatchResult <pre>@matchSourceWithRegexPattern_WtPregMatchResult</pre>"; //if(_isDev('ip',1)){ dump($message ); return; }
				\Drupal::logger($type = 'redirect_regex')->log($severity = /*'info'*/'notice', $message,
					[ '@matchSourceWithRegexPattern_WtPregMatchResult' => print_r($matchSourceWithRegexPattern_WtPregMatchResult,true) ]);
		}
/*<<<*/
      $response = new TrustedRedirectResponse($url->setAbsolute()->toString(), $redirect->getStatusCode(), []);
      $response->addCacheableDependency($redirect);
      $event->setResponse($response);
    }
  }

  /**
   * Prior to set the response it check if we can redirect.
   *
   * @param \Symfony\Component\HttpKernel\Event\GetResponseEvent $event
   *   The event object.
   * @param \Drupal\Core\Url $url
   *   The Url where we want to redirect.
   */
  protected function setResponse(GetResponseEvent $event, Url $url) {
    // Set the response if the regex redirect is valid.
    $request = $event->getRequest();
    $this->context->fromRequest($request);

    parse_str($request->getQueryString(), $query);
    $url->setOption('query', $query);
    $url->setAbsolute(TRUE);

    if (!$url->isRouted() || $this->redirectChecker->canRedirect($request, $url->getRouteName())) {
      // Add the 'rendered' cache tag, so that we can invalidate all responses
      // when settings are changed.
      $response = new TrustedRedirectResponse($url->toString(), 301);
      $response->addCacheableDependency(CacheableMetadata::createFromRenderArray([])->addCacheTags(['rendered']));
      $event->setResponse($response);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    // This needs to run before RouterListener::onKernelRequest(), which has
    // a priority of 32. Otherwise, that aborts the request if no matching
    // route is found.
    $events[KernelEvents::REQUEST][] = ['onKernelRequestCheckRegexRedirect', 33];
    return $events;
  }

}
