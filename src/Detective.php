<?php

namespace Aternos\Mclogs;

use Aternos\Codex\Minecraft\Log\MinecraftLog;
use Aternos\Mclogs\Translator\CodexTranslator;

class Detective extends \Aternos\Codex\Detective\Detective
{
    protected string $defaultLogClass = MinecraftLog::class;

    public function __construct()
    {
        CodexTranslator::init();
        $this->addDetective(new \Aternos\Codex\Minecraft\Detective\Detective())
            ->addDetective(new \Aternos\Codex\Hytale\Detective\Detective());
    }
}