<?php
namespace OCA\Journeys\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Stores manually entered trip dates independently of the journal entry range. */
class Version0801Date20261123 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options) {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();
        $table = $schema->getTable('journeys_journals');
        $changed = false;
        foreach (['trip_start_date', 'trip_end_date'] as $column) {
            if (!$table->hasColumn($column)) {
                $table->addColumn($column, Types::DATE, ['notnull' => false]);
                $changed = true;
            }
        }
        return $changed ? $schema : null;
    }
}
