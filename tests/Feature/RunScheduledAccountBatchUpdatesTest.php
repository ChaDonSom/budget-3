<?php

namespace Tests\Feature;

use App\Jobs\RunScheduledAccountBatchUpdates;
use App\Models\Account;
use App\Models\AccountBatchUpdate;
use App\Models\User;
use App\Notifications\AccountBatchUpdateHandledNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RunScheduledAccountBatchUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_applies_due_updates_notifies_and_schedules_the_next_recurrence()
    {
        Notification::fake();

        $user = User::factory()->create(['timezone' => 'America/New_York']);
        $account = Account::factory()->create(['user_id' => $user->id, 'amount' => 100]);
        $today = Carbon::now()->tz($user->timezone)->format('Y-m-d');

        $due = AccountBatchUpdate::create(['user_id' => $user->id, 'batch' => 0, 'note' => '', 'date' => $today, 'notify_me' => true, 'weeks' => 2]);
        $due->accounts()->attach($account->id, ['amount' => 25]);

        $future = AccountBatchUpdate::create(['user_id' => $user->id, 'batch' => 0, 'note' => '', 'date' => Carbon::parse($today)->addDays(3)->format('Y-m-d')]);
        $future->accounts()->attach($account->id, ['amount' => 1000]);

        (new RunScheduledAccountBatchUpdates)->handle();

        $this->assertSame(125, (int) $account->fresh()->amount);
        $this->assertNotNull($due->fresh()->done_at);
        $this->assertNull($future->fresh()->done_at);
        $this->assertTrue(\DB::table('audits')->where('auditable_id', $account->id)->whereNotNull('batch')->exists());

        $next = $due->fresh()->nextRecurrence;
        $this->assertSame(Carbon::parse($today)->addWeeks(2)->format('Y-m-d'), Carbon::parse($next->date)->format('Y-m-d'));
        $this->assertSame(25, (int) $next->accounts()->first()->pivot->amount);

        Notification::assertSentTo($user, AccountBatchUpdateHandledNotification::class);
    }
}
