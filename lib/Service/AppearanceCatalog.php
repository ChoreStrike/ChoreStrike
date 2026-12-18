<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Exception\ValidationException;
use OCP\IL10N;

/**
 * Icons and colours of floors and rooms (CS-PLAN-092 WP-S, FEAT-UX-055,
 * D-092-56).
 *
 * A stored icon or colour is a key of this catalog, never a colour value:
 * the client maps a colour key to its two theme values and an icon key to
 * a bundled glyph (`src/utils/appearance.js` holds the same lists). The
 * catalog holds every icon of the room types and `Home`, so what the setup
 * stores stays valid. Values stored before the catalog stay as they are;
 * one it does not hold shows the default on the client.
 */
final class AppearanceCatalog {
	/** @var list<string> */
	public const ICONS = [
		'Home', 'Building', 'Townhouse', 'Garage', 'Utensils', 'Oven',
		'Coffee', 'Sofa', 'Tv', 'Fireplace', 'Bed', 'Baby',
		'Bath', 'Toilet', 'DoorOpen', 'Briefcase', 'Desktop', 'BookOpen',
		'Gamepad2', 'Guitar', 'PaintBrush', 'Dumbbell', 'WashingMachine', 'Shirt',
		'Package', 'Toolbox', 'Car', 'Bicycle', 'Trees', 'Plant',
		'Sun', 'Pool', 'Paw',
	];

	/** @var list<string> */
	public const COLORS = ['red', 'orange', 'yellow', 'lime', 'green', 'teal', 'sky', 'blue', 'indigo', 'purple', 'pink', 'grey'];

	/** Whether a value is an icon key of the catalog. */
	public static function isIcon(mixed $value): bool {
		return is_string($value) && in_array($value, self::ICONS, true);
	}

	/** Whether a value is a colour key of the catalog. */
	public static function isColor(mixed $value): bool {
		return is_string($value) && in_array($value, self::COLORS, true);
	}

	/**
	 * The appearance a request names: only the fields it gave. The empty
	 * value is null, which is *automatic*; a field left out (null) is not
	 * part of the answer and stays as it is.
	 *
	 * @param IL10N $l For the client-safe refusal
	 * @param mixed $icon Raw value, null when left out
	 * @param mixed $color Raw value, null when left out
	 * @param bool $iconRequired A room always has an icon: its empty value is refused
	 * @return array{icon?: ?string, color?: ?string}
	 * @throws ValidationException for a value the catalog does not hold, before any write
	 */
	public static function changes(IL10N $l, mixed $icon, mixed $color, bool $iconRequired = false): array {
		$changes = [];
		foreach (['icon' => $icon, 'color' => $color] as $field => $value) {
			if ($value === null) {
				continue;
			}
			$key = is_string($value) ? trim($value) : $value;
			$automatic = $key === '' && !($field === 'icon' && $iconRequired);
			$known = $field === 'icon' ? self::isIcon($key) : self::isColor($key);
			if (!$automatic && !$known) {
				throw new ValidationException($field === 'icon' ? $l->t('Unknown icon') : $l->t('Unknown colour'));
			}
			$changes[$field] = $automatic ? null : $key;
		}
		return $changes;
	}
}
