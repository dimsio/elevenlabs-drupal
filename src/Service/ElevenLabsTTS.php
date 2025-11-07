<?php

namespace Drupal\tts_elevenlabs\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Field\FieldItemInterface;
use Psr\Log\LoggerInterface;
use GuzzleHttp\ClientInterface;
use Drupal\node\NodeInterface;

class ElevenLabsTTS {

  protected ClientInterface $httpClient;
  protected ConfigFactoryInterface $configFactory;
  protected FileSystemInterface $fileSystem;
  protected LoggerInterface $logger;

  public function __construct(
    ClientInterface $http_client,
    ConfigFactoryInterface $config_factory,
    FileSystemInterface $file_system,
    LoggerInterface $logger
  ) {
    $this->httpClient = $http_client;
    $this->configFactory = $config_factory;
    $this->fileSystem = $file_system;
    $this->logger = $logger;
  }

  /**
   * Build a single string from node fields.
   */
  public function buildTextFromNode(NodeInterface $node): string {
    $config = $this->configFactory->get('tts_elevenlabs.settings');
    $fields_selector = $config->get('fields_selector') ?: [];
    $texts = [];

    if (!empty($fields_selector)) {
      foreach ($fields_selector as $field_name) {
        if ($node->hasField($field_name) && !$node->get($field_name)->isEmpty()) {
          $item = $node->get($field_name)->first();
          $texts[] = $this->fieldToText($this->extractItemText($item));
        }
      }
    }
    else {
      foreach ($node->getFields() as $field_name => $field) {
        $type = $node->get($field_name)->getFieldDefinition()->getType();
        if (in_array($type, ['text_with_summary','text_long','text','string_long','string'], true)
          && !$node->get($field_name)->isEmpty()) {
          $item = $node->get($field_name)->first();
          $texts[] = $this->fieldToText($this->extractItemText($item));
        }
      }
    }

    $text = trim(implode("\n\n", array_filter($texts)));
    return $text;
  }

  protected function fieldToText(string $value): string {
    $value = strip_tags($value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
  }

  protected function extractItemText(FieldItemInterface $item): string {
    $type = $item->getFieldDefinition()->getType();

    if ($type === 'text_with_summary') {
      $summary = (string) $item->get('summary')->getString();
      if (trim($summary) !== '') {
        return $summary;
      }
      return (string) $item->get('value')->getString();
    }

    // text_long, text, string_long, string → use value
    return (string) $item->get('value')->getString();
  }

  /**
   * Generate and save audio file for a node. Returns saved URI.
   */
  public function generateForNode(NodeInterface $node): string {
    $config  = $this->configFactory->get('tts_elevenlabs.settings');
    $apiKey  = $config->get('api_key');
    $voiceId = $config->get('voice_id');
    $dir     = $config->get('directory') ?: 'public://tts_elevenlabs';

    if (empty($apiKey) || empty($voiceId)) {
      throw new \RuntimeException('ElevenLabs API key and Voice ID must be configured.');
    }

    $this->fileSystem->prepareDirectory(
      $dir,
      FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS
    );

    $text = $this->buildTextFromNode($node);
    if ($text === '') {
      throw new \RuntimeException('No text content found to synthesize.');
    }

    $endpoint = sprintf('https://api.elevenlabs.io/v1/text-to-speech/%s/stream', $voiceId);

    $payload = [
      'text' => $text,
      'model_id' => 'eleven_multilingual_v2',
      'voice_settings' => [
        'stability' => 0.5,
        'similarity_boost' => 0.8,
      ],
      // Recommended to set explicitly:
      'output_format' => 'mp3_44100_128',
    ];

    try {
      $response = $this->httpClient->request('POST', $endpoint, [
        'headers' => [
          'xi-api-key' => $apiKey,
          'Accept' => 'audio/mpeg',
          'Content-Type' => 'application/json',
        ],
        'json' => $payload,
        'http_errors' => FALSE,
        'timeout' => 120,
      ]);

      if ($response->getStatusCode() !== 200) {
        $body = (string) $response->getBody();
        $this->logger->error('ElevenLabs TTS failed: @code @msg', [
          '@code' => $response->getStatusCode(),
          '@msg' => $body,
        ]);
        throw new \RuntimeException('TTS request failed. See logs for details.');
      }

      $data = $response->getBody()->getContents();
      $uri  = rtrim($dir, '/') . '/' . $node->id() . '.mp3';

      // Replace old file if exists (and write atomically-ish).
      $real = $this->fileSystem->realpath($uri);
      if ($real && file_exists($real)) {
        @unlink($real);
      }

      // Ensure directory exists (again, in case it was removed).
      $this->fileSystem->prepareDirectory(
        dirname($uri),
        FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS
      );

      // Write and lock.
      file_put_contents($this->fileSystem->realpath($uri), $data, LOCK_EX);

      // Set perms.
      $this->fileSystem->chmod($uri, 0644);

      return $uri;
    }
    catch (\Throwable $e) {
      $this->logger->error('TTS generation error: @msg', ['@msg' => $e->getMessage()]);
      throw $e;
    }
  }
}
