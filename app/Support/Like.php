<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Pencarian LIKE yang aman: karakter wildcard dari pengguna (% dan _) diperlakukan sebagai
 * huruf biasa, bukan "cocok dengan apa saja". Kata kunci "%" tidak lagi menampilkan semua data.
 * Sintaks `LIKE ? ESCAPE '!'` berlaku sama di MySQL/MariaDB dan SQLite; di PostgreSQL (Supabase)
 * dipakai ILIKE agar pencarian tetap tidak membedakan huruf besar/kecil.
 */
class Like
{
    /** Pola "mengandung" untuk dipakai sebagai binding. */
    public static function contains(string $value): string
    {
        return '%'.strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /** Potongan SQL untuk kolom tetap (bukan input pengguna). */
    public static function sql(string $column): string
    {
        return $column.' '.self::operator()." ? escape '!'";
    }

    /** Operator LIKE yang tidak peka huruf besar/kecil untuk driver database aktif. */
    public static function operator(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }
}
