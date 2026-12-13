<?php
declare(strict_types=1);

/**
 * PulsePoll configuration.
 *
 * This build is intentionally vulnerable. Keep LAB_ENABLED true only for
 * authorised use, and set an IP allowlist or enable the optional access gate
 * before exposing it beyond your own machine.
 */

const LAB_ENABLED = true;

/**
 * Optional access gate. Leave the hash empty to let visitors straight in.
 * This build is intentionally vulnerable: set an IP allowlist or enable this
 * gate before exposing it beyond your own machine.
 *
 * Generate a hash with:
 *   php -r "echo password_hash('your-password', PASSWORD_DEFAULT), PHP_EOL;"
 */
const LAB_GATE_PASSWORD_HASH = '';

/**
 * Optional IP allowlist. Leave empty to allow any IP.
 * Example: ['203.0.113.10', '198.51.100.25']
 */
const ALLOWED_IPS = [];

const LAB_BUILD = '1.0';
