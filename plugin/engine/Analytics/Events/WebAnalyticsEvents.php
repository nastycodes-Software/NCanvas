<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics\Events;

/**
 * The analytics events an automation can start from.
 *
 * Deliberately few. Analytics produces thousands of rows an hour, and a
 * flow that fires per pageview would be a flow that fires per pageview.
 * What is emitted is what has a meaning of its own: a goal reached, a
 * custom event the page's author named, and the settings changing hands.
 */
final class WebAnalyticsEvents
{
    public const GOAL_COMPLETED = 'web.analytics.goal.completed';
    public const EVENT_TRACKED = 'web.analytics.event.tracked';
    public const SETTINGS_UPDATED = 'web.analytics.settings.updated';

    /** @return list<string> */
    public static function all(): array
    {
        return [self::GOAL_COMPLETED, self::EVENT_TRACKED, self::SETTINGS_UPDATED];
    }
}
