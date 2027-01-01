<?php

declare(strict_types=1);

use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use Phinx\Migration\AbstractMigration;

final class NotificationsTableUpdates extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        $templates = NotifierBuilderModels::templatesTable();
        $table = $this->table('notifications-messages');
        if ($table->exists() && !$this->hasTable($templates)) {
            $table->rename($templates);
            $table->save();
        }

        $table = $this->table($events = NotifierBuilderModels::eventsTable());
        if ($table->hasColumn('id_item')) {
            $this->changeItemStructure($table);
            $topics = NotifierBuilderModels::topicsTable();
            $this->execute(
                "
                UPDATE `$events` 
                JOIN `$topics` ON `$events`.`id_topic` = `$topics`.`id`
                SET `$events`.`target_type` = `$topics`.`target`
             "
            );
        }
    }

    protected function changeItemStructure($table)
    {
        $table->removeIndex(['id_item']);
        $table->save();

        $table->renameColumn('id_item', 'target_id');
        $table->addColumn('target_type', 'string', ['limit' => 100, 'null' => true, 'after' => 'target_id']);
        $table->addIndex(['target_type', 'target_id'], ['name' => 'idx_target_type_id']);
        $table->save();
    }
}