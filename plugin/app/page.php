<?php

if (!defined('ABSPATH')) {
    exit;
}

// The document is escaped where the engine and WordPress build it.
echo NCanvas\Front::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
