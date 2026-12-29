<?php

namespace Aternos\Mclogs\Translator;

use Aternos\Codex\Minecraft\Translator\Translator;

class CodexTranslator extends Translator
{
    protected const string DEFAULT_LANGUAGE_CODE = 'cs';
    protected const string OVERRIDES_DIR = __DIR__ . '/../../lang';

    /**
     * Register this translator as the active codex-minecraft Translator instance
     * and switch it to Czech.
     */
    public static function init(string $language = self::DEFAULT_LANGUAGE_CODE): static
    {
        if (!parent::$instance instanceof static) {
            parent::$instance = new static();
        }

        /** @var static $instance */
        $instance = parent::$instance;
        $instance->setLanguage($language);
        return $instance;
    }

    /**
     * Merge built-in codex-minecraft translations with project-local overrides in lang/<lang>.json.
     *
     * @return string[]
     */
    protected function loadTranslations(): array
    {
        if (isset($this->translations[$this->language])) {
            return $this->translations[$this->language];
        }

        $translations = parent::loadTranslations();

        $overrideFile = static::OVERRIDES_DIR . '/' . $this->language . '.json';
        if (file_exists($overrideFile)) {
            $content = file_get_contents($overrideFile);
            if ($content !== false) {
                $overrides = json_decode($content, true);
                if (is_array($overrides)) {
                    $translations = array_merge($translations, $overrides);
                }
            }
        }

        return $this->translations[$this->language] = $translations;
    }
}
