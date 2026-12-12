console.log('modules/~wt/wt_views_custom_del/js/viewsCustomDel.js'); ///modules/~wt/wt_plus/js/viewsCustomDel.js

function onEscapeRewriteEls(e){ //console.log('f.onEscapeRewriteEls',e.code);
	if(e.code == 'Escape'){ headerDLink = document.getElementById('headerDLink'); /*console.clear();*/ console.log('Escape');
		var searchParamsObj = {}; const Id = 'wid'; /*for get IDs perTows*/
		if(headerDLink && headerDLink.style.length){ //console.log('headerDLink'); 
					table = document.querySelector('table.views-table'); //const indexCol = 'path';
					/*get indexOf firstCol*/ wtEl = table.tHead.querySelector('th'); //idFirstCol = table.tHead.querySelector('th').id;
						indexFirstCol = (match = table.tHead.querySelector('th').id.match(/view-(.*?)-table-column/)) ? match[1] : null;
						//console.log(indexFirstCol);
			function deleteEmptySPQ(searchParams){/** delEmpty keys and keys_op and trim*/ /*console.log('f.deleteEmptySPQ');*/
				const searchParamsObj = Object.fromEntries(searchParams);
				for(const key in searchParamsObj){ const value = searchParamsObj[key];
					//console.log(`key: ${key}: (${value})` ); //searchParams.get(key)
					if(!value){ delete searchParamsObj[key]; searchParams.delete(key); searchParams.delete(key + '_op');
					} else if( /^\s|\s$/.test(value) ) searchParams.set(key, value.trim());
			    } //console.log(searchParamsObj);
				for(const key in searchParamsObj)/*delete `_op` if not match value, only condition */
					if (key.includes('_op')){ const regex = new RegExp(key.replace('_op', '') + '[^&]*=', 'g');
						/*if( ( matches = [...searchParams.toString().matchAll(regex)]) ){
							//console.log(`\t ${key} `+matches.length,matches);
							if(matches.length <= 1) searchParams.delete(key);
						}*/ if((matches = [...searchParams.toString().matchAll(regex)]).length <= 1) searchParams.delete(key);
					} //console.log(searchParams); //console.log( decodeURI(searchParams.toString()) );
			}			
			/*getColumn*/
			/* getURLSearchParams. */ /* забираем ссылку колонки ID из TH. */
			if( //wSelect = document.querySelector(`table.views-table th[id^=view-${indexCol}-table-column] a`)
				thIndexLink = table.querySelector('th[id^=view-'+/*indexFirstCol*/Id+'-table-column] a') ){ //console.log(thIndexLink);
					queryesString = thIndexLink.getAttribute('href');/*get href from current sort column*///console.log('qString',queryesString);
				/*Operations with query*/ searchParams = new URLSearchParams(queryesString); //console.log(searchParams);
					/*delEmpty keys and keys_op and trim*/deleteEmptySPQ(searchParams);//console.log(searchParams.toString(),searchParams);
					/*Move keys to start */ //searchParamsObj = {/*'del':0*/};
						//	for(const value of ['items_per_page'/*,'sort'*/]) searchParamsObj[value] = searchParams.get(value);
						//	searchParamsObj =/*merge*/{...searchParamsObj, ...Object.fromEntries(searchParams)};
						searchParamsObj = { 'items_per_page': searchParams.get('items_per_page'), ...Object.fromEntries(searchParams) };
					//isActive_href = table.querySelector('th.is-active a').href; console.log(isActive_href);
					if( wtEl = table.querySelector('th.is-active a').href.split('?')[1] ){/*set isActive col order*/
						searchParams = new URLSearchParams(wtEl);
						//console.log(searchParams.toString());
							//['order','sort'].forEach((value) => { searchParamsObj[value] = searchParams.get(value); });
							searchParamsObj['order'] = searchParams.get('order');
							searchParamsObj['sort'] = searchParams.get('sort') == 'asc' ? 'desc' : 'asc';
					} //console.log(searchParamsObj);
					var commonPathQueries = new URLSearchParams(searchParamsObj).toString(); //console.log(commonPathQueries);
					queryesString = '?del=0&' + commonPathQueries /*new URLSearchParams(searchParamsObj).toString()*/;
						//console.log(queryesString,searchParamsObj);
			} /*headerDLink*/ headerDLink.setAttribute('href', queryesString); /* clickableCSS*/headerDLink.style = '';
			console.log(777,headerDLink);
			if( wSelect = document.getElementById('headerDLinkShow') ) wSelect.innerHTML = decodeURIComponent(queryesString);

			/* peRow (linkDel)*/ //console.log(commonPathQueries);
			if( !(/*delCell*/delCellViewsField = document.querySelectorAll('td.delRowJS' +'.views-field')) /*if we not use del as viewsField*/
				|| !delCellViewsField.length ){
				/** Append virtual column (to the end) with links `del` (per row) */ //console.log('if.!delCellViewsField');
				document.querySelectorAll('.views-table').forEach(function(table){
					//table.tHead.rows[0].insertAdjacentHTML('beforeend', '<th></th>'); /*add empty tableHead*/
table.tHead.rows[0].insertAdjacentHTML('beforeend', '<th class="delRowJS"></th>');
					table.tBodies[0].querySelectorAll('tr').forEach(function(row){ /*add table rows */ console.log('rows');
						var wid = row.querySelector('.views-field-' + Id).textContent.trim(); /*get wid*/
						row.insertAdjacentHTML('beforeend', '<td class="delRowJS">'
							+ '<a href="?del=1&wid[value]=' + wid + '&' + commonPathQueries + '" class="dLink" style="">del</a></td>');
//row.insertAdjacentHTML('beforeend', '<td class="delRowJS"><a href="?del=1&wid[value]=' + wid + '&' + commonPathQueries + '" style="color:red;">del</a></td>');
					});
				});
			} else /* Old variant: use del as viewsField. delete later*/
			if(delCellViewsField.length){ console.log('if.delRowJS',delCellViewsField);
				/*do:visibility th column*/ if( wtEl = table.querySelector('th.delRowJS.views-field') ) wtEl.style.display = 'table-cell';
				delCellViewsField.forEach(function(item, index){ //console.log(item,item.getElementsByTagName('a') );
					if( elDLink = item.getElementsByTagName('a')[0] ){ console.log(elDLink,elDLink.length/*,elDLink.href*/);
						/*css set*/ elDLink.style.cursor = 'default';/*clicable link*/
									elDLink.parentElement.style.display = 'table-cell';/*visibility td*/
						/*const*/ /*path*/twigFieldPattern = elDLink.href.split('?');/*separ path and queryes in twig*/
							//console.log(twigFieldPattern);
						/*let*/ searchParamsDLink = new URLSearchParams(twigFieldPattern[1]);
									//console.log('*',searchParamsDLink.toString(),Object.fromEntries(searchParamsDLink));
			/*v.nLoop*/	const [firstKey, firstValue] = [...searchParamsDLink.entries()][0];
							//console.log(`firstKey: ${firstKey}, firstValue: ${firstValue}`);
						if(!firstValue){/*get data from cell*/ /*console.log('if.notFirst');*/ const row = item.closest('tr');
							const fieldValueTCell = row.querySelector('td.views-field-' + firstKey)?.innerText.trim();
								//console.log(`fieldValueTCell: ` + fieldValueTCell.length + ` ${fieldValueTCell}`);
							searchParamsDLink.set(firstKey, fieldValueTCell/*.substring(0,128)*/);
						} //else console.log('else.isFirst');
						if(searchParamsDLink.get(firstKey).length > 128){ //console.log('if');
							searchParamsDLink.set(firstKey, searchParamsDLink.get(firstKey).substring(0,128));
							searchParamsDLink.set(firstKey+'_op', 'starts');
						} else searchParamsDLink.set(firstKey+'_op', '=');
						/*save current page queryes (filter values) as one queryArray REFerer*/
							searchParamsCurrent = new URLSearchParams(
								//Array.from(searchParams.entries()).map(([key, value]) => [`ref[${key}]`, value])
								//Object.entries(searchParamsObj).map(([key, value]) => [`ref[${key}]`, value])
								Object.entries(searchParamsObj).map(([key, value]) => ['ref[' + key.replace(/\[/g, '][') + ']', value])
							); //console.log('searchParamsCurrent:',searchParamsCurrent.toString(),searchParamsCurrent);
						elDLink.href = twigFieldPattern[0]+'?del=1&' + searchParamsDLink.toString() + '&' + searchParamsCurrent;
							//console.log(elDLink); console.log(/*elDLink,*/elDLink.href);
					} //console.log(searchParamsDLink.toString(),searchParamsDLink/*,Object.fromEntries(searchParamsDLink)*/);
				});
			} //else console.log('else.delRowJS.views-field');
		}
	}
} /*add function on key*/ document.addEventListener('keydown', onEscapeRewriteEls/*, {once:true}*/);

/*jQuery*/ if(false){
(function ($, Drupal) {
  Drupal.behaviors.myCustomBehavior = {
    attach: function (context, settings) { console.clear(); console.log('jQueryDrupal.behaviors');
      const delFieldsKeysPHP = window.delFieldsKeysPHP; const delFieldsKeysJS = delFieldsKeysPHP.map(k => 'views-field-' + k);
      	console.log('delFieldsKeysJS', delFieldsKeysJS);
      $(context).find('td.delRowJS').once('my-custom-del').each(function () { const elDLink = this.querySelector('a'); console.log(elDLink,elDLink.href);
        if (elDLink) { //console.log('if',this,elDLink.querySelector('a')/*.attr('href')*/);
          const row = this.closest('tr');
          const path = row.querySelector(/*`td.${delFieldsKeysJS[0]}`*/'td.' + delFieldsKeysJS[0])?.textContent.trim();
          const lang = row.querySelector(/*`td.${delFieldsKeysJS[1]}`*/'td.' + delFieldsKeysJS[1])?.textContent.trim();
          console.log('Row:', row.rowIndex, 'Path:', path, 'Lang:', lang);
        }
      });
    }
  };
})(jQuery, Drupal);
}//ifFalse

/*</script>*/