<?php


namespace Drupal\tts_elevenlabs\Controller;


use Drupal\Core\Messenger\MessengerTrait;
use Drupal\Core\Url;
use Drupal\tts_elevenlabs\Service\ElevenLabsTTS;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;


class GenerateController extends ControllerBase {
    use MessengerTrait;


    protected ElevenLabsTTS $tts;


    public static function create(ContainerInterface $container) {
        $instance = new static();
        $instance->tts = $container->get('tts_elevenlabs.client');
        return $instance;
    }


    public function generate(NodeInterface $node) {
        $config = $this->config('tts_elevenlabs.settings');
        $enabled = $config->get('enabled_bundles') ?: [];
        if (!in_array($node->bundle(), $enabled, TRUE)) {
            $this->messenger()->addWarning($this->t('This content type is not enabled for TTS. Check module settings.'));
            return $this->redirect('entity.node.canonical', ['node' => $node->id()]);
        }


        try {
            $uri = $this->tts->generateForNode($node);
            $this->messenger()->addStatus($this->t('Audio generated and saved to @uri', ['@uri' => $uri]));
        }
        catch (\Throwable $e) {
            $this->messenger()->addError($this->t('Failed to generate audio: @msg', ['@msg' => $e->getMessage()]));
        }


        return $this->redirect('entity.node.canonical', ['node' => $node->id()]);
    }
}