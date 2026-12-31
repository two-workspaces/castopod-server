<?php

declare(strict_types=1);

namespace Modules\Install\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\Shield\Entities\User;
use Modules\Auth\Models\UserModel;
use Modules\PodcastImport\Entities\TaskStatus;

/**
 * Added by the Railway template and run before the site opens: makes sure the owner's account
 * exists with the password from the service variables, and frees jobs a redeploy cut short.
 */
class RailwayPrepare extends BaseCommand
{
    protected $group = 'Install';

    protected $name = 'railway:prepare';

    protected $description = 'Creates the owner from ADMIN_* and frees interrupted jobs.';

    public function run(array $params): int
    {
        $password = (string) getenv('ADMIN_PASSWORD');
        $users = new UserModel();
        $owner = $users->where('is_owner', true)->first();

        if (! $owner instanceof User) {
            $db = db_connect();
            $db->transException(true)->transStart();
            $users->save(new User([
                'username' => (string) getenv('ADMIN_USERNAME'),
                'email'    => (string) getenv('ADMIN_EMAIL'),
                'password' => $password,
                'is_owner' => true,
            ]));
            $users->findById($users->getInsertID())
                ->addGroup(setting('AuthGroups.mostPowerfulGroup'));
            $db->transComplete();
            echo "owner created\n";
        } elseif (getenv('RAILWAY_RESET_PASSWORD') === '1') {
            // ADMIN_PASSWORD was changed on Railway since the last boot.
            $owner->fill(['password' => $password]);
            $users->save($owner);
            echo "owner's password set from ADMIN_PASSWORD\n";
        }

        // A clip or an import that was running when the container stopped would stay "running",
        // and Castopod starts no other one while that lasts.
        $db = db_connect();
        $db->table('clips')
            ->whereIn('status', ['running', 'pending'])
            ->update(['status' => 'queued', 'job_started_at' => null]);
        if ($db->affectedRows() > 0) {
            echo $db->affectedRows(), " interrupted video clips queued again\n";
        }

        helper('podcast_import');
        foreach (service('settings')->get('Import.queue') ?? [] as $task) {
            if ($task->status === TaskStatus::Running) {
                $task->fail('Interrupted by a redeploy.');
                echo "an interrupted podcast import was marked as failed\n";
            }
        }

        return 0;
    }
}
