<?php

declare(strict_types=1);

namespace KetPHP\Translator\Tests\Unit\Abstract;

use KetPHP\Translator\Common\TranslationLoaderInterface;
use KetPHP\Translator\Locale;
use KetPHP\Translator\Translator;
use PHPUnit\Framework\TestCase;

abstract class AbstractTranslationLoaderTest extends TestCase
{

    protected TranslationLoaderInterface $loader;

    abstract public function testLoader(): void;

    public function testLoaderContent(): void
    {
        $this->assertEquals([
            'key.message' => 'You have new message',
            'key.message_count' => 'You have {count} new messages',
            'key.message_plural' => 'You have {count} new message[count:[one:|other:s]]'
        ], ($this->loader)());
    }

    public function testTranslatorWithLoader(): void
    {
        $translator = new Translator(Locale::ENGLISH);
        $translator->addLoader(Locale::ENGLISH, $this->loader);

        $this->assertEquals('You have new message', $translator->translate('key.message'));
        $this->assertEquals('You have {count} new messages', $translator->translate('key.message_count'));
        $this->assertEquals('You have 2 new messages', $translator->translate('key.message_count', ['count' => 2]));
        $this->assertEquals('You have {count} new message[count:[one:|other:s]]', $translator->translate('key.message_plural'));
        $this->assertEquals('You have 1 new message[count:[one:|other:s]]', $translator->translate('key.message_plural', ['count' => 1]));
        $this->assertEquals('You have 2 new message[count:[one:|other:s]]', $translator->translate('key.message_plural', ['count' => 2]));
        $this->assertEquals('You have 1 new message', $translator->translate('key.message_plural', ['count' => 1], plural: true));
        $this->assertEquals('You have 2 new messages', $translator->translate('key.message_plural', ['count' => 2], plural: true));
    }
}