<?php


namespace Drupal\tts_elevenlabs\Form;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\Entity\NodeType;


class SettingsForm extends ConfigFormBase {


public function getFormId() {
return 'tts_elevenlabs_settings_form';
}
protected function getEditableConfigNames() {
return ['tts_elevenlabs.settings'];
}


public function buildForm(array $form, FormStateInterface $form_state) {
$config = $this->config('tts_elevenlabs.settings');


$form['api'] = [
'#type' => 'details',
'#title' => $this->t('API settings'),
'#open' => TRUE,
];


$form['api']['api_key'] = [
'#type' => 'password',
'#title' => $this->t('ElevenLabs API key'),
'#default_value' => $config->get('api_key') ? '********' : '',
'#description' => $this->t('Create a key at elevenlabs.io. Stored in config.'),
];


$form['api']['voice_id'] = [
'#type' => 'textfield',
'#title' => $this->t('Default Voice ID'),
'#default_value' => $config->get('voice_id') ?: '',
'#description' => $this->t('e.g. Rachel, Bella, etc. (the internal voice id string)'),
'#required' => TRUE,
];


$form['storage'] = [
'#type' => 'details',
'#title' => $this->t('Storage'),
'#open' => TRUE,
];


$form['storage']['directory'] = [
'#type' => 'textfield',
'#title' => $this->t('Directory (stream wrapper)'),
'#default_value' => $config->get('directory') ?: 'public://tts_elevenlabs',
'#description' => $this->t('Use public:// or private://'),
'#required' => TRUE,
];


// Choose which content types are enabled.
$bundles = NodeType::loadMultiple();
$options = [];
foreach ($bundles as $machine => $type) {
$options[$machine] = $type->label();
}


$form['enabled_bundles'] = [
'#type' => 'checkboxes',
'#title' => $this->t('Enable on content types'),
'#options' => $options,
'#default_value' => $config->get('enabled_bundles') ?: [],
];


$form['advanced'] = [
'#type' => 'details',
'#title' => $this->t('Advanced'),
'#open' => FALSE,
];


$form['advanced']['fields_selector'] = [
'#type' => 'textarea',
'#title' => $this->t('Fields to include (one per line, optional)'),
'#default_value' => implode("\n", $config->get('fields_selector') ?: []),
'#description' => $this->t('If empty, all text-like fields will be concatenated. Use field machine names (e.g. body, field_summary).'),
];


return parent::buildForm($form, $form_state);
}

public function submitForm(array &$form, FormStateInterface $form_state) {
$config = $this->config('tts_elevenlabs.settings');


// Only replace API key if user entered something visible.
$api_key_input = $form_state->getValue('api_key');
if (!empty($api_key_input) && $api_key_input !== '********') {
$config->set('api_key', $api_key_input);
}


$config
->set('voice_id', $form_state->getValue('voice_id'))
->set('directory', $form_state->getValue('directory'))
->set('enabled_bundles', array_values(array_filter($form_state->getValue('enabled_bundles'))))
->set('fields_selector', array_filter(preg_split('/\r?\n/', $form_state->getValue('fields_selector') ?? '')))
->save();


parent::submitForm($form, $form_state);
}
}