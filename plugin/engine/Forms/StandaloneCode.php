<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * Loads the deployed runtime's own classes into NCanvas.
 *
 * Some questions have to be answered identically in two places: what a form's
 * e-mail template renders to, whether a proof-of-work answer is correct, what a
 * recipient list resolves to. Answering them twice — once for the editor's
 * preview and once on the customer's webspace — is how a preview comes to show
 * something the deployed site does not send.
 *
 * So there is one implementation, it lives with the runtime that ships it, and
 * NCanvas loads it from there. The classes are plain PHP with no NCanvas
 * dependency (that is the rule the standalone bundle exists to keep), so
 * loading them costs a `require` and creates no dependency in the other
 * direction: the runtime still knows nothing about NCanvas.
 */
final class StandaloneCode
{
    /** Load order matters: these have no autoloader on the other side either. */
    private const FILES = [
        'MailTemplate.php',
        'MailAction.php',
        'Challenge.php',
        'Guard.php',
    ];

    private static ?bool $loaded = null;

    /** @return bool whether the runtime's sources are available in this installation */
    public static function load(): bool
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        $source = dirname(__DIR__, 2) . '/resources/runtime/standalone/src';
        foreach (self::FILES as $file) {
            $path = $source . '/' . $file;
            if (!is_file($path)) {
                return self::$loaded = false;
            }
            require_once $path;
        }

        return self::$loaded = class_exists(\NCanvas\Framework\Standalone\MailTemplate::class, false);
    }

    /** @throws \RuntimeException when this installation is missing the runtime sources */
    public static function require(): void
    {
        if (!self::load()) {
            throw new \RuntimeException('The standalone runtime sources are missing from this installation.');
        }
    }
}
