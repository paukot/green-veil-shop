<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Issues invoice and credit note numbers: one series per document type and year, with no gaps.
 *
 * Call it inside the transaction that saves the document. The counter row stays locked until
 * that transaction commits, so a rollback hands the same number to the next document.
 */
class DocumentNumbers
{
    public const string INVOICE = 'invoice';

    public const string CREDIT_NOTE = 'credit_note';

    private const array PREFIXES = [
        self::INVOICE => 'GV-INV',
        self::CREDIT_NOTE => 'GV-CN',
    ];

    public function next(string $type): string
    {
        $year = (int) now()->format('Y');

        return DB::transaction(function () use ($type, $year): string {
            // Create the year's counter if this is its first document. A concurrent insert of
            // the same row is absorbed by the unique index.
            DB::table('document_sequences')->insertOrIgnore([
                'type' => $type,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('document_sequences')
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first(['id', 'last_number'])
                ?? throw new RuntimeException("The {$type} sequence for {$year} could not be created.");

            $number = (int) $sequence->last_number + 1;

            DB::table('document_sequences')->where('id', $sequence->id)->update([
                'last_number' => $number,
                'updated_at' => now(),
            ]);

            return sprintf('%s-%d-%06d', self::PREFIXES[$type] ?? strtoupper($type), $year, $number);
        });
    }
}
