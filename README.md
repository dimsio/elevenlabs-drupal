# ElevenLabs TTS for Nodes


## What it does
- Adds a settings page at **Configuration → Media → ElevenLabs TTS**.
- Adds a local task button **“Generate audio (TTS)”** on node pages for enabled content types.
- Saves the generated audio at `public://tts_elevenlabs/{nid}.mp3`.
- Injects an HTML5 audio player on the node view when the file exists.


## Install
1. Place this module in `web/modules/custom/tts_elevenlabs` (or `modules/custom` depending on your setup).
2. Enable it at `/admin/modules`.
3. Go to `/admin/config/media/tts-elevenlabs` and set:
- API key (from elevenlabs.io)
- Default voice ID
- Storage directory (default: `public://tts_elevenlabs`)
- Enable the content types you want
4. Visit a node of an enabled type and click **“Generate audio (TTS)”**.


## Permissions
- Grant **Generate TTS audio for nodes** to the appropriate roles.


## Notes
- If you prefer private storage, set directory to `private://tts_elevenlabs` and ensure your private files are configured.
- For very long texts, consider chunking and concatenation; the sample uses a single request.
- Adjust `model_id` and `voice_settings` to your ElevenLabs plan and preferences.