<?php //print '/modules/~wt/wt_views_custom_del/files/header.php'; /* include('sites/default/files/private/~scripts/~testViewsHeader3.php'); return; !*/ RETURN;
//print '<apan style="">xxx</span>'; //font-weight:bold; font-style:italic;font-size: large;
	//print '<span title=\"' . $_SERVER['REQUEST_URI'] . '\">viewURL</span>'; //if( isset($_GET) ) print 'GET'; //print_r($_GET);

	global $currentPath;
	/*$path*/ //$cPath = $_SERVER['REQUEST_URI']; $fromPath = $_SERVER['HTTP_REFERER']??''; //$dRequest = \Drupal::request();
		$path = [/*$cPath*/'current' => $_SERVER['REQUEST_URI'],/*$fromPath*/'from' => $_SERVER['HTTP_REFERER']??''];
		$urlQs = \Drupal::request()->query->all();
	//print '<pre>'; print_r($dRequest->query->all()); print '</pre>'; //print_r($_GET);
	/** 1)DELETE 2) Show message of deleted 3) Redirect to del=0 */ global $collectArr;
		//print ' from:'.$path['from'].' count:'.count($collectArr??[]);
		//dump(strstr(http_build_query($dRequest->query->all(), '', '&'), '&'), http_build_query($dRequest->query->all(), '', '&')/*, $dRequest->query->all()*/);
		/*2*/	if($collectArr && /*$dRequest->get('del') == 1*/ $urlQs['del']??null == 1 ){
					\Drupal::database()->delete('watchdog')->condition('wid', $collectArr, 'IN')->execute();
		/*3*/		$message = '('.count($collectArr).' items were deleted) For '
									. urldecode( strstr(http_build_query(/*$dRequest->query->all()*/$urlQs, '', '&'), '&') )
									. '<br>' . implode(', ', $collectArr); drupal_set_message($message, 'warning');
		/*4*/	/*REDIRECT after del*/ /*create url where unset del,wid*/
					$urlQsMain = array_filter($urlQs, function($k){ return !preg_match('/^(?:del|wid)$/',$k); }, ARRAY_FILTER_USE_KEY);
					//_printR($urlQs); _printR($urlQsMain); dump('xxx',$urlQs,$urlQsMain);
						$urlMain = $currentPath . ($urlQsMain ? '?' . http_build_query($urlQsMain, '', '&') : '' ); //dump("urlMain: {$urlMain}");
		//dump($path,$currentPath . ( $ref = $_GET['ref'] ? '?' . http_build_query($_GET['ref'], '','&') : '' ));
						$redirectTo = /*case repeat with del=0*/ str_contains($path['from'], 'del=')
										? str_replace('del=1', 'del=0', $path['current'])
			/*case single row delLink*/	: ( !empty($urlQs['wid']['value'])
											? $urlMain
				/*use ref[] queryes*/		: $currentPath . ( ($ref = $_GET['ref']??null)  ? ('?' . http_build_query($ref, '','&')) : '' )
											); //dump($redirectTo,$ref??''); //_dsm( urldecode($currentPath) ); _dsm( urldecode($redirectTo) );
					if($redirectTo) $redirect = new \Symfony\Component\HttpFoundation\RedirectResponse($redirectTo); $redirect->send(); exit;
				}
	// ---------<< DELETE <<------------
	/** ELSE generate and show (at top) header redLink `DELete` */
	//$pathQueriesArr/*$_GET*/= \Drupal::request()->query->all(); /*get queryes as array*/
	//$pathQueriesArr = array_filter($pathQueriesArr, function($v){ return (is_string($v) && $v) || (is_array($v) && !empty(array_filter($v,'strlen'))); });/*delEmpty*/
//_printR($_GET);
	/*Get queryes fromURL*/ //$wGET = array_filter($_GET, function($v){ return (is_string($v) && $v) || (is_array($v) && !empty(array_filter($v,'strlen'))); });
	/*Get queryes fromURL*/ //dump('$_GET',$_GET??[]);
		$wGET = array_filter($_GET, function($value, $key){ return
			//$key == 'del' || (is_string($value) && $value) || (is_array($value) && !empty(array_filter($value,'strlen')));
			/*any but not `sort|order`*/preg_match('/^(?!sort|order).*$/', $key) /*$key != 'sort' && $key != 'order' */
			/*do error crash filter not equals wid (below)*/
			// /* del ends `_op` and not '..._op' */ && ( !str_ends_with($key, '_op') || isset($wGET[strstr($key, '_op', 'before')]) )
				&& ($key == 'del'/*save `del`*/|| (is_string($value) && $value) ||
				(is_array($value) && !empty(array_filter($value,'strlen'))) );
														}, ARRAY_FILTER_USE_BOTH); //dump('$wGET',$wGET); //_printR($wGET);
		//$wGET= array_filter($wGET, function($key){/*byKeys*/ /* del ends `_op` and not '..._op' */
		//	return !str_ends_with($key, '_op') || isset($wGET[strstr($key, '_op', 'before')]); }, ARRAY_FILTER_USE_KEY);
		/*move elemtnts $wGET To start*/
			if( /*$dRequest->get('items_per_page')*/ isset($wGET['items_per_page']) && key($wGET) != 'items_per_page' )
				$wGET = ['items_per_page' => $wGET['items_per_page']] + $wGET;
				//$wGET += isset($_GET['del']) ? ['del' => $_GET['del']] : []; _printR($wGET); //_printR($_GET);
/*delCheck show*/
	if(	/*hideIf goFromMainOnCheckLink*/ !( str_contains($path['current'], 'del') && !str_contains($path['from'], 'del') ) &&
		( !isset($_GET['del']) || $_GET['del'] != 1 )/*on del pages*/){
	/*v.TWIG*/	//print '<a id=\"headerDLink\" style=\"cursor:not-allowed;\" href=\"#\" title=\"Press Escape (before click this) for set actual link.\">delCheck</a>';
		$doc = <<<'EOD'
<a id='headerDLink' style='cursor:not-allowed;' href='#' title='Press Escape (before click this) for set actual link.'>delCheck</a>
EOD; print $doc;
	/*v.PHP*/	
				//global $JSexecute; $JSexecute = true; 
/*show DELete! and where: */
	} //else
//var_dump(/*$dRequest->query->all()*/$path['from']??'',!str_contains($path['from']??'', '?del=0')); /*$path['current']*/ );
	if( //isset(/*$_GET*/$wGET[/*'order'*/'del']) /*!str_contains($path['current'],'ajax') && !empty($_GET)*/ /*isset($_GET)*/
		/*hideIf onDelPages*/ //( str_contains($path['current'], 'del') && str_contains($path['from'], 'del') ) &&
		/*show only on DelPages*//*isset($wGET['del'])*/str_contains($path['current'], 'del')
			&& /*hideIf*/ !(/*reInput new value*/str_contains($path['current'], 'ajax') /*|| str_contains($path['from']??'', '?del=0')*/ )
			//&&/*after del act*/!str_contains($path['from']??'', '?del=0')
		){ //print '<br>';
		/*v.2*/ $link = strstr($path['current'], '?', /*$before_needle=*/true);/*getURL*/ //dump($wGET); //print $dRequest->get('del');
	if(false){
			$link/*addQuery*/.= '?' . http_build_query( ['del' => /*$del*/ !$dRequest->get('del') || $dRequest->get('del') == 0 ? 1 : 0 ] + $wGET); //var_dump($link);
	/*TWIG!*/ $doc = <<<END
<a id='delLinkAct' style='color:red;' href='{$link}' title='{$link}'>
END;
			print ' ' . $doc . '<b>DELete</b>'
				//. ( !str_contains($path['from']??'', '?del=0') !$dRequest->get('order') || $dRequest->get('del') == 0 ?'DELete!':'reCheckDel')
				. '</a>:&thinsp;' /*where:*/ . ( /*isset($wGET['order'])*/!$dRequest->get('order') || $dRequest->get('del') == 0
					? /*'where: '.*/ /*test*//*str_replace('&', ' &',*/ urldecode(/*get after del*/substr($link, strpos($link, '&') +1)) /*)*/ . '<br>'
					: '' );

	}
			$link/*addQuery*/.= '?' . http_build_query( ['del' => /*$del*/ !isset($urlQs['del']) || $urlQs['del'] == 0 ? 1 : 0 ] + $wGET);
	/*TWIG!*/ $doc = <<<END
<a id='delLinkAct' style='color:red;' href='{$link}' title='{$link}'>
END;
			print ' ' . $doc . '<b>DELete</b>'
				. '</a>:&thinsp;' /*where:*/	. ( /*isset($wGET['order'])*/!isset($urlQs['order']) || $urlQs['del'] == 0
					? /*'where: '.*/ /*test*//*str_replace('&', ' &',*/ urldecode(/*get after del*/substr($link, strpos($link, '&') +1)) /*)*/ . '<br>'
					: '' );
	}
// ---------