<?php

namespace Drupal\emaillog\Form;

use Drupal\Component\Utility\Unicode;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a setting UI for emaillog.
 */
class EmaillogConfigForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'email_log_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getEditableConfigNames() {
    return ['emaillog.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, Request $request = NULL) { //dump( $this->config('emaillog.settings')->get() );
    $severity_levels = RfcLogLevel::getLevels();

    $form['emaillog'] = [
      /*WTMod*/ '#type' => 'details', '#open' => false, //'#type'           => 'fieldset',
      '#title'          => $this->t('Email addresses for each severity level'),
      '#description'    => $this->t('Enter an email address for each severity level. For example, you may want to get emergency and critical levels to your pager or mobile phone, while notice level messages can go to a regular email. If you leave the email address blank for a severity level, no email messages will be sent for that severity level.'),
      '#collapsible'    => TRUE,
      '#collapsed'      => /*FALSE*/true/*WTmod*/,
    ];
    foreach ($severity_levels as $severity => $level) {
      $key = 'emaillog_' . $severity;
      $form['emaillog'][$key] = [
        '#type'           => 'textfield',
        '#title'          => $this->t('Email address for severity %description', ['%description' => Unicode::ucfirst($level->render())]),
        '#default_value'  => $this->config('emaillog.settings')->get($key),
        '#description'    => $this->t('The email address to send log entries of severity %description to.', ['%description' => Unicode::ucfirst($level->render())]),
      ];
/*WT+:wt_email_common. Add placeholder ifIs wtEmailCommon */ if( $wtEmailCommon = $this->config('emaillog.settings')->get('wt_email_common') )
							$form['emaillog'][$key]['#attributes']['placeholder'] = $wtEmailCommon;
    }

    $form['debug_info'] = [
      /*WTMod*/ '#type' => 'details', '#open' => false, //'#type'           => 'fieldset',
      '#title'          => $this->t('Additional debug info'),
      '#description'    => $this->t('Additional debug information that should be attached to email alerts. Note that this information could be altered by other modules using <em>hook_emaillog_debug_info_alter(&$debug_info)</em>'),
      '#collapsible'    => TRUE,
      '#collapsed'      => TRUE,
      '#tree'           => TRUE,
    ];
    $debug_info_settings = $this->config('emaillog.settings')->get('emaillog_debug_info');
    $status = [];

    $form['debug_info']['variables'] = [
      '#type' => 'table',
      '#header' => array_merge(['empty' => ""], $severity_levels),
      '#attributes' => [
        'id' => 'permissions',
      ],
    ];

    foreach (_emaillog_get_debug_info_callbacks() as $debug_info_key => $debug_info_callback) {
      $row = NULL;

      // Permission row.
      $row['first'] = [
        '#type' => 'item',
        '#markup' => $debug_info_callback,
        '#attributes' => [
          'class' => ['variable']
        ],
      ];
      foreach ($severity_levels as $level_id => $description) {
        $row[$level_id] = [
          '#title' => "",
          '#type' => 'checkbox',
          '#attributes' => [
            'class' => ['variable'],
          ],
          '#default_value' => $debug_info_settings[$level_id][$debug_info_key] ?? FALSE,
        ];
      }
      $form['debug_info']['variables'][$debug_info_key] = $row;
    }

    $form['debug_info']['emaillog_backtrace_replace_args'] = [
      '#type'           => 'checkbox',
      '#title'          => $this->t('Replace debug_backtrace() argument values with types'),
      '#description'    => $this->t('By default <em>debug_backtrace()</em> will return full variable information in the stack traces that it produces. Variable information can take quite a bit of resources, both while collecting and adding to the alert email, therefore here by default all variable values are replaced with their types only. Warning - unchecking this option could cause your site to crash when it tries to send an alert email with too big stack trace!'),
      '#default_value'  => $this->config('emaillog.settings')->get('emaillog_backtrace_replace_args'),
      '#weight'         => 1,
    ];
    $form['limits'] = [
      /*WTMod*/ '#type' => 'details', '#open' => false, //'#type'           => 'fieldset',
      '#title' => t('Email sending limits'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
    ];
    $form['limits']['emaillog_max_similar_emails'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Maximum number of allowed consecutive similar email alerts'),
      '#description' => $this->t('Upper limit of email alerts sent consecutively with the same or very similar message. Leave empty for no limit.'),
      '#default_value' => $this->config('emaillog.settings')->get('emaillog_max_similar_emails'),
    ];
    $form['limits']['emaillog_max_consecutive_timespan'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email alerts should be considered "consecutive" if sent within'),
      '#field_suffix' => $this->t('minutes from each other'),
      '#description' => $this->t('Longest possible period between two email alerts being sent to still be considered consecutive. Leave empty for no limit.'),
      '#default_value' => $this->config('emaillog.settings')->get('emaillog_max_consecutive_timespan'),
    ];
    $form['limits']['emaillog_max_similarity_level'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Maximum allowed similarity level between consecutive email alerts'),
      '#description' => '<p>' . $this->t('Highest similarity level above which new email alerts will not be sent anymore if "Maximum number of allowed consecutive similar email alerts" has been reached and email alerts are considered "consecutive" (time period between each previous and next one is smaller than defined above). Possible values range from 0 to 1, where 1 stands for two identical emails.') . '</p>'
      . '<p>' . $this->t('For example setting "Maximum number of allowed consecutive similar email alerts" to 5, "Email alerts should be considered consecutive if sent within" to 5 minutes and "Similarity level" to 0.9 would mean that only 5 email alerts would be sent within 5 minutes if Watchdog entries are similar in at least 90%.') . '</p>'
      . '<p>' . $this->t("(Note that similarity level is calculated using PHP's <a href='@similar_text_url'>similar_text()</a> function, with all its complexity and implications.)", ['@similar_text_url' => Url::fromUri('http://php.net/similar_text')->getUri()]) . '</p>',
      '#default_value' => $this->config('emaillog.settings')->get('emaillog_max_similarity_level'),
    ];

/*WT+: plus custom settings*/ $descriptionRegex = 'regex pattern with flag:(i) without wrap //';
	$form['wt'] = ['#type' => /*'fieldset'*/'details', '#open' => TRUE, '#title' => 'wtCustom settings', //'#collapsible' => TRUE, '#collapsed' => FALSE,
		/*'#description' => 'EXCLUDE PATTERNS case-insensitive!'*/];
	$form['wt']['wt_email_common'] = ['#type' => 'textfield', '#title' => "Common email",
		'#description' => "If set then will be used this email instead 'Email addresses for each severity level'",
		'#default_value' => $this->config('emaillog.settings')->get('wt_email_common'),];
	$form['wt']['wt_exclude_channel'] = ['#type' => 'textarea', '#rows' => 4, '#title' => "exclude Type's|Severity",//'#field_prefix' => '/(','#field_suffix' => ')/i',
		'#attributes' => ['style' => 'min-width:50%'], '#description' => 'Separate by comma. If Severity, after `|` (e.g.: page not found, smtp|error, php)',
		'#default_value' => $this->config('emaillog.settings')->get('wt_exclude_channel'),];
	$form['wt']['wt_exclude_subject'] = ['#title' => 'exclude in letterLogSubject (regex pattern)', '#type' => 'textarea', '#rows' => 3,
		'#description' => "{$descriptionRegex} e.g.: cron|banned", '#default_value' => $this->config('emaillog.settings')->get('wt_exclude_subject'), ];
	$form['wt']['wt_exclude_message'] = ['#type' => 'textarea', '#rows'=>1,'#title' => 'exclude in letterLogMessage (regex pattern)',
		'#description' => $descriptionRegex, 
		'#default_value' => $this->config('emaillog.settings')->get('wt_exclude_message'), /*'#attributes' => ['style' => 'width:95%'], '#maxlength' => 180,*/];
	$form['wt']['wt_exclude_body'] = ['#type' => 'textarea', '#rows' => 1,'#title' => 'exclude in EmailBody (regex pattern)', '#default_value'
		=> $this->config('emaillog.settings')->get('wt_exclude_body'), '#description' => $descriptionRegex . " This search in text of e-mail with flags [is]", ];
	/* asArray */$form['wt']['wt_exclude_uid'] = ['#type' => 'textfield', '#title' => 'exclude User\s IDs', '#description' => "Separate by comma.",
		'#default_value' => implode(',', $this->config('emaillog.settings')->get('wt_exclude_uid')??[]), /*'#field_prefix' => '/(', '#field_suffix' => ')/i',*/ ];
	$form['wt']['wt_exclude_ip'] = ['#type' => 'textfield', '#title' => 'exclude User IP\s (regex pattern)', '#description' => $descriptionRegex,
		'#default_value' => $this->config('emaillog.settings')->get('wt_exclude_ip'), /*'#field_prefix' => '/(', '#field_suffix' => ')/i',*/];
	$form['wt']['wt_translate_subject'] = ['#type' => 'checkbox', '#title' => 'Translate subject (Y\N)',
		'#description' => 'If is - it discard flag (below) Use legascy', '#default_value' => $this->config('emaillog.settings')->get('wt_translate_subject'),];
	$form['wt']['wt_custom_subject'] = ['#type' => 'textfield', '#title' => 'Custom subject',
		'#description' => "Legacy email subject is: &acute;<i>[@site_name] @severity_desc: Alert from your web site</i>&acute;. 
			New version is: &acute;<i>[@site_name] @severity_desc: @dblog_message</i>&acute;<br />
			You can set custom version (use args @site_name, @severity_desc, @dblog_message and [tokens]) e.g: <b>[[site:url-brief]] @severity_desc: @dblog_message</b>
			OR leave empty.",
		'#default_value' => $this->config('emaillog.settings')->get('wt_custom_subject'),];
/*WT+: module enable\disable*/
    //$form['wt_switcher'] = ['#type' => 'fieldset', '#title' => 'Enable\Disable EmailLog module /wt', '#collapsible' => TRUE,'#collapsed' => TRUE,];
    $form['wt']['wt_module_enable'] = ['#type' => 'checkbox', '#title' => 'Enable', '#title' => 'Enable\Disable EmailLog module /wt',
    	'#default_value'  => $this->config('emaillog.settings')->get('wt_module_enable'),];
/*<<<*/

    $form['legacy'] = [
      /*WTMod*/ '#type' => 'details', '#open' => true, //'#type'           => 'fieldset',
      '#title' => t('Legacy settings'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
    ];

    $form['legacy']['emaillog_legacy_subject'] = [
      '#type'           => 'checkbox',
      '#title'          => $this->t('Use legacy email subject'),
      '#description'    => $this->t('Older versions of this module were using email subject "%subject", while currently it is being set to beginning of Watchdog message. This option allows to switch back to previous version of email subject.', [
        '%subject'        => $this->t('[@site_name] @severity_desc: Alert from your web site'),
      ]),
      '#default_value'  => $this->config('emaillog.settings')->get('emaillog_legacy_subject'),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => 'Save Configuration',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $userInputValues = $form_state->getUserInput();

    if ($userInputValues['emaillog_max_similar_emails'] && !$userInputValues['emaillog_max_similarity_level']) {
      $form_state->setErrorByName('emaillog_max_similarity_level', $this->t('You need to provide value for %field1 field when specifying %field2.', [
        '%field1' => 'Maximum allowed similarity level between consecutive email alerts',
        '%field2' => 'Maximum number of allowed consecutive similar emails',
      ]));
    }
    if ($userInputValues['emaillog_max_similarity_level'] && !$userInputValues['emaillog_max_similar_emails']) {
      $form_state->setErrorByName('emaillog_max_similar_emails', $this->t('You need to provide value for %field1 field when specifying %field2.', [
        '%field1' => 'Maximum number of allowed consecutive similar emails',
        '%field2' => 'Maximum allowed similarity level between consecutive email alerts',
      ]));
    }
    if ($userInputValues['emaillog_max_consecutive_timespan'] && !$userInputValues['emaillog_max_similar_emails']) {
      $form_state->setErrorByName('emaillog_max_similar_emails', $this->t('You need to provide value for %field1 field when specifying %field2.', [
        '%field1' => 'Maximum number of allowed consecutive similar emails',
        '%field2' => 'Email alerts should be considered "consecutive" if sent within',
      ]));
    }
    if ($userInputValues['emaillog_max_consecutive_timespan'] && !$userInputValues['emaillog_max_similarity_level']) {
      $form_state->setErrorByName('emaillog_max_similarity_level', $this->t('You need to provide value for %field1 field when specifying %field2.', [
        '%field1' => 'Maximum allowed similarity level between consecutive email alerts',
        '%field2' => 'Email alerts should be considered "consecutive" if sent within',
      ]));
    }
    if ($userInputValues['emaillog_max_similarity_level']) {
      if (!is_numeric($userInputValues['emaillog_max_similarity_level'])) {
        $form_state->setErrorByName('emaillog_max_similarity_level', $this->t('Value of %field cannot contain any non-numeric characters.', [
          '%field' => 'Maximum allowed similarity level between consecutive email alerts',
        ]));
      }
      if ($userInputValues['emaillog_max_similarity_level'] < 0 || $userInputValues['emaillog_max_similarity_level'] > 1) {
        $form_state->setErrorByName('emaillog_max_similarity_level', $this->t('Value of %field needs to be in [0-1] range.', [
          '%field' => 'Maximum allowed similarity level between consecutive email alerts',
        ]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $userInputValues = $form_state->getUserInput();
    $config = $this->config('emaillog.settings');

    $severity_levels = RfcLogLevel::getLevels();

    $debug_info = [];
    foreach (array_keys($severity_levels) as $level_id) {
      foreach (array_keys(_emaillog_get_debug_info_callbacks()) as $variable_id) {
        if (!empty($userInputValues['debug_info']['variables'][$variable_id][$level_id])) {
          $debug_info[$level_id][$variable_id] = 1;
        }
      }
    }

    foreach (array_keys($severity_levels) as $level_id) {
/*WT+:wt_email_common*/ if( $userInputValues['wt_email_common'] == $userInputValues['emaillog_' . $level_id] ) $config->set('emaillog_' . $level_id, ''); else /*<<<*/
      $config->set('emaillog_' . $level_id, $userInputValues['emaillog_' . $level_id]);
    }

    $config->set('emaillog_backtrace_replace_args', $userInputValues['debug_info']['emaillog_backtrace_replace_args']);
    $config->set('emaillog_debug_info', $debug_info);
    $config->set('emaillog_max_similar_emails', $userInputValues['emaillog_max_similar_emails']);
    $config->set('emaillog_max_consecutive_timespan', $userInputValues['emaillog_max_consecutive_timespan']);
    $config->set('emaillog_max_similarity_level', $userInputValues['emaillog_max_similarity_level']);
    $config->set('emaillog_legacy_subject', $userInputValues['emaillog_legacy_subject']);
/*WT+: plus custom settings*/
		$config->set('wt_email_common', $userInputValues['wt_email_common']); $config->set('wt_exclude_channel', $userInputValues['wt_exclude_channel']);
		$config->set('wt_exclude_subject', $userInputValues['wt_exclude_subject']); $config->set('wt_exclude_message', $userInputValues['wt_exclude_message']);
			$config->set('wt_exclude_body', $userInputValues['wt_exclude_body']);
		$config->set('wt_exclude_ip', $userInputValues['wt_exclude_ip']);
		/* as array */	$wt_exclude_uids = ($wt_exclude_uids = $userInputValues['wt_exclude_uid'])	? array_map('trim', explode(',', $wt_exclude_uids) )
																									: []; //dump($wt_exclude_uids);
						$config->set('wt_exclude_uid', $wt_exclude_uids);
		$config->set('wt_translate_subject', $userInputValues['wt_translate_subject']); $config->set('wt_custom_subject', $userInputValues['wt_custom_subject']);
		$config->set('wt_module_enable', $userInputValues['wt_module_enable']);
/*<<<*/

    $config->save();
  }

}
