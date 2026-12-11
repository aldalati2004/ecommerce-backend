<?php

namespace App\Console\Commands;

use App\Domain\Customers\CustomerEmail;
use App\Domain\Customers\CustomerPhone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class NormalizeAccountIdentities extends Command
{
    protected $signature = 'users:normalize-identities {--apply : Apply safe changes after checking all identities}';

    protected $description = 'Audit account email and phone normalization, including archived accounts';

    public function handle(): int
    {
        return DB::transaction(function () {
            $apply = (bool) $this->option('apply');
            if (DB::connection()->getDriverName() === 'pgsql') {
                if ($apply) {
                    DB::statement('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
                } elseif (DB::transactionLevel() === 1) {
                    DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                }
            }

            $groups = ['email' => [], 'phone' => []];
            $changes = [];
            $invalid = 0;
            foreach (DB::table('users')->select('id', 'email', 'phone')->lazyById() as $user) {
                $email = CustomerEmail::normalize($user->email);
                $phone = CustomerPhone::normalize($user->phone);
                foreach (['email' => $email, 'phone' => $phone] as $field => $value) {
                    $original = $user->{$field};
                    if ($field === 'phone' && $original === null) {
                        continue;
                    }
                    $valid = $value !== null && ($field === 'phone'
                        || Validator::make(['email' => $value], ['email' => 'required|email|max:255'])->passes());
                    if (! $valid) {
                        $this->warn("Invalid {$field} on user {$user->id}.");
                        $invalid++;
                        // Even invalid legacy emails participate in the new database uniqueness rule.
                        if ($value !== null) {
                            $groups[$field][$value][] = $user->id;
                        }

                        continue;
                    }
                    $groups[$field][$value][] = $user->id;
                    if ($value !== $original) {
                        $changes[$user->id][$field] = $value;
                    }
                }
            }

            $conflicts = 0;
            foreach ($groups as $field => $values) {
                foreach ($values as $ids) {
                    if (count($ids) > 1) {
                        $this->error("Collision for {$field}. User IDs: ".implode(', ', $ids));
                        $conflicts++;
                    }
                }
            }
            foreach ($changes as $id => $fields) {
                $this->line('Normalization candidates on user '.$id.': '.implode(', ', array_keys($fields)));
            }
            $this->info(sprintf('%d account(s) with normalization candidates, %d invalid value(s), %d collision(s).', count($changes), $invalid, $conflicts));
            if ($conflicts > 0) {
                $this->error('Resolve collisions before applying normalization.');

                return self::FAILURE;
            }
            if ($apply) {
                foreach ($changes as $id => $fields) {
                    DB::table('users')->where('id', $id)->update($fields);
                }
            }

            return self::SUCCESS;
        });
    }
}
