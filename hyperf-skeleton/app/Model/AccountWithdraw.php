<?php
namespace App\Model;

use Hyperf\DbConnection\Model\Model;

class AccountWithdraw extends Model
{
    protected ?string $table = 'account_withdraws';
    public bool $incrementing = false;
    protected string $keyType = 'string';
    protected array $fillable = [
        'id','account_id','method','amount','scheduled','scheduled_for',
        'done','error','error_reason','processed_at'
    ];

    public function pix()
    {
        return $this->hasOne(AccountWithdrawPix::class, 'account_withdraw_id', 'id');
    }
}