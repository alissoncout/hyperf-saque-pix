<?php
namespace App\Model;

use Hyperf\DbConnection\Model\Model;

class Account extends Model
{
    protected ?string $table = 'accounts';
    public bool $incrementing = false;
    protected string $keyType = 'string';
    protected array $fillable = ['id','name','balance'];
}