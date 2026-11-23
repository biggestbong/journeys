<?php
namespace OCA\Journeys\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Adds optional camper diary data to the existing journal structure. */
class Version0800Date20261123 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options) {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();
        $changed = false;

        if (!$schema->hasTable('journeys_campsites')) {
            $table = $schema->createTable('journeys_campsites');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('entry_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('name', Types::STRING, ['length' => 255, 'notnull' => true]);
            $table->addColumn('lat', Types::FLOAT, ['notnull' => true]);
            $table->addColumn('lon', Types::FLOAT, ['notnull' => true]);
            $table->addColumn('nightly_price', Types::DECIMAL, ['precision' => 12, 'scale' => 3, 'notnull' => false]);
            $table->addColumn('currency', Types::STRING, ['length' => 3, 'notnull' => false]);
            $table->addColumn('amenities', Types::TEXT, ['notnull' => false]);
            $table->setPrimaryKey(['id'], 'jcs_pk');
            $table->addIndex(['entry_id'], 'jcs_entry_idx');
            $changed = true;
        }

        if (!$schema->hasTable('journeys_day_routes')) {
            $table = $schema->createTable('journeys_day_routes');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('journal_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('route_date', Types::DATE, ['notnull' => true]);
            $table->setPrimaryKey(['id'], 'jdr_pk');
            $table->addUniqueIndex(['journal_id', 'route_date'], 'jdr_journal_date_uidx');
            $changed = true;
        }

        if (!$schema->hasTable('journeys_route_points')) {
            $table = $schema->createTable('journeys_route_points');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('route_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('sort_order', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('lat', Types::FLOAT, ['notnull' => true]);
            $table->addColumn('lon', Types::FLOAT, ['notnull' => true]);
            $table->addColumn('label', Types::STRING, ['length' => 255, 'notnull' => false]);
            $table->setPrimaryKey(['id'], 'jrp_pk');
            $table->addUniqueIndex(['route_id', 'sort_order'], 'jrp_route_order_uidx');
            $changed = true;
        }

        return $changed ? $schema : null;
    }
}
