<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * CS-PLAN-092 WP-S (ADR-025, D-092-53, D-092-56): the cleanliness history
 * and the appearance of floors and rooms.
 *
 * `chorestrike_room_days` holds one row per room and house-local day: the
 * room's derived cleanliness as the last timeline pass of that day read
 * it. A past day cannot be derived again once rules and assignees have
 * changed, so these rows are history, not a cache.
 *
 * Floors get an icon and a colour, rooms a colour (rooms have an icon
 * since the baseline). All three are keys of the appearance catalog and
 * empty until somebody chooses: null means automatic.
 *
 * Two indexes serve the statistics read (FEAT-UX-058), which is bounded
 * by the day a miss was recorded and by the work day of a completion:
 * measured on three years of history, it walked every closed cycle of
 * the house without them (D-092-58).
 *
 * Schema only; no stored row is read or rewritten.
 */
class Version1039Date20261217000000 extends SimpleMigrationStep {
	/**
	 * @param IOutput $output
	 * @param Closure $schemaClosure The `\Closure` returns a `ISchemaWrapper`
	 * @param array $options
	 * @return null|ISchemaWrapper
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('chorestrike_room_days')) {
			$table = $schema->createTable('chorestrike_room_days');
			$table->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true]);
			$table->addColumn('house_id', 'bigint', ['notnull' => true]);
			$table->addColumn('room_id', 'bigint', ['notnull' => true]);
			// The house-local day as `Y-m-d` text: compared as a plain string on every provider.
			$table->addColumn('day_key', 'string', ['notnull' => true, 'length' => 10]);
			// Unrounded, in hundredths of a percent: 0 to 10000.
			$table->addColumn('cleanliness', 'integer', ['notnull' => true]);
			$table->addColumn('recorded_at', 'datetime', ['notnull' => true]);
			$table->setPrimaryKey(['id'], 'pk_room_days');
			$table->addUniqueIndex(['room_id', 'day_key'], 'uniq_room_day');
			$table->addIndex(['house_id', 'day_key'], 'idx_room_days_house_day');
		}

		$floors = $schema->getTable('chorestrike_floors');
		foreach (['icon' => 64, 'color' => 32] as $name => $length) {
			if (!$floors->hasColumn($name)) {
				$floors->addColumn($name, 'string', ['notnull' => false, 'length' => $length]);
			}
		}
		$rooms = $schema->getTable('chorestrike_rooms');
		if (!$rooms->hasColumn('color')) {
			$rooms->addColumn('color', 'string', ['notnull' => false, 'length' => 32]);
		}

		$cycles = $schema->getTable('chorestrike_cycles');
		if (!$cycles->hasIndex('idx_cycle_house_outcome')) {
			$cycles->addIndex(['house_id', 'outcome', 'created_at'], 'idx_cycle_house_outcome');
		}
		$completions = $schema->getTable('chorestrike_completed_tasks');
		if (!$completions->hasIndex('idx_ct_work_date')) {
			$completions->addIndex(['work_date'], 'idx_ct_work_date');
		}

		return $schema;
	}
}
