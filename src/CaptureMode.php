<?php

/*
 * This file is part of mrcaspan/flarum2-mail-catcher.
 *
 * For license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace MrCaspan\MailCatcher;

use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Database\ConnectionInterface;

/**
 * The capture mode chosen at the top of the admin page:
 *   off     - mail is sent normally, nothing is stored
 *   catch   - mail is stored and NOT sent
 *   log     - mail is sent AND stored, until switched off. Rolling: only the
 *             last log_window days are kept (older emails of ANY status are deleted)
 *   forward - mail is sent ONLY to forward_to (not to its recipients), nothing is stored
 */
class CaptureMode
{
    public const OFF = 'off';
    public const CATCH = 'catch';
    public const LOG = 'log';
    public const FORWARD = 'forward';

    public const MAX_WINDOW = 30;
    public const DEFAULT_WINDOW = 7;

    public const MODE_KEY = 'mrcaspan-flarum2-mail-catcher.mode';
    public const WINDOW_KEY = 'mrcaspan-flarum2-mail-catcher.log_window';
    public const FORWARD_KEY = 'mrcaspan-flarum2-mail-catcher.forward_to';

    public function __construct(
        protected ConnectionInterface $db,
        protected SettingsRepositoryInterface $settings
    ) {
    }

    /**
     * Read straight from the settings table (not the cached repository) so a
     * change or an expiry is picked up even by a long-running queue worker.
     *
     * @return array{mode: string, window: ?int, forwardTo: ?string}
     */
    public function current(): array
    {
        $values = $this->db->table('settings')
            ->whereIn('key', [self::MODE_KEY, self::WINDOW_KEY, self::FORWARD_KEY])
            ->pluck('value', 'key');

        $mode = $values[self::MODE_KEY] ?? self::OFF;
        $window = (int) ($values[self::WINDOW_KEY] ?? 0);
        $window = $window >= 1 && $window <= self::MAX_WINDOW ? $window : self::DEFAULT_WINDOW;
        $forwardTo = $values[self::FORWARD_KEY] ?? null;
        $forwardTo = $forwardTo && filter_var($forwardTo, FILTER_VALIDATE_EMAIL) ? $forwardTo : null;

        $state = ['mode' => self::OFF, 'window' => null, 'forwardTo' => $forwardTo];

        if ($mode === self::CATCH) {
            $state['mode'] = self::CATCH;
        } elseif ($mode === self::LOG) {
            $state['mode'] = self::LOG;
            $state['window'] = $window;
        } elseif ($mode === self::FORWARD && $forwardTo) {
            $state['mode'] = self::FORWARD;
        }

        return $state;
    }

    public function set(string $mode, int $days = 1, ?string $forwardTo = null): void
    {
        $this->settings->set(self::MODE_KEY, $mode);

        if ($mode === self::LOG) {
            $this->settings->set(self::WINDOW_KEY, (string) $days);
        }

        // Keep the last forward address so the Forward modal can suggest it again.
        if ($mode === self::FORWARD && $forwardTo) {
            $this->settings->set(self::FORWARD_KEY, $forwardTo);
        }
    }

    public function toArray(): array
    {
        $state = $this->current();

        return [
            'mode' => $state['mode'],
            'window' => $state['window'],
            'forwardTo' => $state['forwardTo'],
            'maxWindow' => self::MAX_WINDOW,
        ];
    }
}
