<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Categories\CategoryGenerator;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Throwable;

/**
 * Kategorien je Tenant per KI erzeugen (SUN-KAT #2).
 *
 * Legt ausschliesslich Kategorien an — ordnet keine Firma zu und aendert oder
 * loescht keine bestehende Kategorie. Ein Fehler bei einem Tenant stoppt die
 * anderen nicht; mindestens ein Fehlschlag ergibt Exit-Code 1.
 */
class TenantsCategoriesGenerate extends Command
{
    protected $signature = 'tenants:categories:generate
        {--tenant= : ID genau eines Tenants (ohne Angabe alle Tenants)}
        {--dry-run : Vorschlaege nur anzeigen, nichts speichern}
        {--force : Auch Tenants mit Kategorien ergaenzen (bestehende bleiben unveraendert)}
        {--count= : Zielzahl der Kategorien (15 bis 30)}';

    protected $description = 'Erzeugt per KI Kategorien fuer Tenants ohne Kategorien';

    private const STATUS_CREATED = 'angelegt';

    private const STATUS_SKIPPED = 'uebersprungen';

    private const STATUS_FAILED = 'fehlgeschlagen';

    private const STATUS_DRY_RUN = 'vorgeschlagen (dry-run)';

    public function handle(CategoryGenerator $generator): int
    {
        $count = $this->option('count') !== null
            ? (int) $this->option('count')
            : (int) config('category-generator.default_count', 20);

        if ($count < $generator->minCount() || $count > $generator->maxCount()) {
            $this->error("--count muss zwischen {$generator->minCount()} und {$generator->maxCount()} liegen.");

            return self::INVALID;
        }

        $tenantId = $this->option('tenant');

        if ($tenantId !== null) {
            $tenant = Tenant::find($tenantId);

            if (! $tenant) {
                $this->error("Tenant mit ID {$tenantId} nicht gefunden.");

                return self::FAILURE;
            }

            $tenants = collect([$tenant]);
        } else {
            $tenants = Tenant::query()->orderBy('id')->get();
        }

        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if ($dryRun) {
            $this->warn('DRY-RUN — es wird nichts gespeichert.');
        }

        $rows = [];

        /** @var Tenant $tenant */
        foreach ($tenants as $tenant) {
            [$status, $number, $note] = $this->processTenant($generator, $tenant, $count, $dryRun, $force);

            $portal = "{$tenant->name} (ID {$tenant->id})";
            $line = "{$portal}: {$status}, {$number}".($note !== '' ? " — {$note}" : '');

            match ($status) {
                self::STATUS_FAILED => $this->error($line),
                self::STATUS_SKIPPED => $this->line($line),
                default => $this->info($line),
            };

            $rows[] = [$portal, $status, $number];
        }

        $this->newLine();
        $this->info('Zusammenfassung');
        $this->table(['Portal', 'Status', 'Anzahl'], $rows);

        $statuses = array_count_values(array_column($rows, 1));
        $failed = $statuses[self::STATUS_FAILED] ?? 0;

        $this->line(sprintf(
            '%d Tenants: %d angelegt, %d vorgeschlagen, %d uebersprungen, %d fehlgeschlagen.',
            count($rows),
            $statuses[self::STATUS_CREATED] ?? 0,
            $statuses[self::STATUS_DRY_RUN] ?? 0,
            $statuses[self::STATUS_SKIPPED] ?? 0,
            $failed,
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: int, 2: string}
     */
    private function processTenant(CategoryGenerator $generator, Tenant $tenant, int $count, bool $dryRun, bool $force): array
    {
        try {
            tenancy()->initialize($tenant);

            $existing = $generator->realCategoryCount();

            if ($existing > 0 && ! $force) {
                return [self::STATUS_SKIPPED, 0, "{$existing} Kategorien vorhanden"];
            }

            $proposals = $generator->generate($tenant, $count);

            if ($dryRun) {
                $this->newLine();
                $this->line("Vorschlaege fuer {$tenant->name} (ID {$tenant->id}):");
                $this->table(
                    ['#', 'Name', 'Slug', 'Beschreibung'],
                    array_map(
                        fn (array $p, int $i): array => [$i + 1, $p['name'], $p['slug'], $p['description']],
                        $proposals,
                        array_keys($proposals),
                    ),
                );

                return [self::STATUS_DRY_RUN, count($proposals), ''];
            }

            return [self::STATUS_CREATED, $generator->store($proposals), ''];
        } catch (Throwable $e) {
            report($e);

            return [self::STATUS_FAILED, 0, $e->getMessage()];
        } finally {
            tenancy()->end();
        }
    }
}
