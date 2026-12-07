<?php

namespace Traq\Tests\Queries;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Traq\Models\CustomField;
use Traq\Queries\TicketFilterQuery;

/**
 * Exercises the filter parsing/SQL-building logic directly, bypassing the constructor
 * (which hits the database via CustomField::forProject()).
 */
class TicketFilterQueryTest extends TestCase
{
    private function query(): TicketFilterQuery
    {
        return (new ReflectionClass(TicketFilterQuery::class))->newInstanceWithoutConstructor();
    }

    private function setProp(TicketFilterQuery $query, string $name, mixed $value): void
    {
        (new ReflectionProperty(TicketFilterQuery::class, $name))->setValue($query, $value);
    }

    private function getProp(TicketFilterQuery $query, string $name): mixed
    {
        return (new ReflectionProperty(TicketFilterQuery::class, $name))->getValue($query);
    }

    private function invoke(TicketFilterQuery $query, string $method, array $args = []): mixed
    {
        return (new ReflectionMethod(TicketFilterQuery::class, $method))->invoke($query, ...$args);
    }

    private function customField(array $data): CustomField
    {
        return new CustomField(array_merge([
            'id' => 1,
            'name' => 'Browser',
            'slug' => 'browser',
            'type' => 'text',
            'ticket_type_ids' => '[0]',
        ], $data), false);
    }

    // ---- processQueryString() ----

    public function testSimpleFieldIsParsed(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['status=1']);

        $this->assertSame(
            ['status' => ['condition' => '', 'values' => ['1']]],
            $this->getProp($query, 'filters')
        );
    }

    public function testLeadingBangNegatesTheCondition(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['status=!1']);

        $this->assertSame(
            ['status' => ['condition' => 'NOT', 'values' => ['1']]],
            $this->getProp($query, 'filters')
        );
    }

    public function testCommaSeparatedValuesAreSplit(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['status=1,2,3']);

        $this->assertSame(['1', '2', '3'], $this->getProp($query, 'filters')['status']['values']);
    }

    public function testPageAndOrderByAreNotTreatedAsFilters(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['page=2&order_by=votes&status=1']);

        $this->assertSame(['status'], array_keys($this->getProp($query, 'filters')));
    }

    public function testAllOpenClosedStartedAreTranslatedToStatusType(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['status=allclosed,allopen']);

        $filters = $this->getProp($query, 'filters');

        $this->assertArrayNotHasKey('status', $filters);
        $this->assertSame(['condition' => '', 'values' => [0, 1]], $filters['status_type']);
    }

    public function testNegatedAllOpenIsStillTranslated(): void
    {
        $query = $this->query();
        $this->invoke($query, 'processQueryString', ['status=!allopen']);

        $this->assertSame(
            ['condition' => 'NOT', 'values' => [1]],
            $this->getProp($query, 'filters')['status_type']
        );
    }

    // ---- resolveSortField() ----

    public function testKnownSortFieldIsMappedToItsColumn(): void
    {
        $query = $this->query();
        $this->setProp($query, 'sortField', 'milestone');
        $this->setProp($query, 'customFields', []);

        $this->assertSame('m.name', $this->invoke($query, 'resolveSortField'));
    }

    public function testCustomFieldSortFieldIsMappedByIndex(): void
    {
        $query = $this->query();
        $this->setProp($query, 'sortField', 'browser');
        $this->setProp($query, 'customFields', [$this->customField(['slug' => 'browser'])]);

        $this->assertSame('cf_0.value', $this->invoke($query, 'resolveSortField'));
    }

    public function testUnknownSortFieldFallsBackToTicketId(): void
    {
        $query = $this->query();
        $this->setProp($query, 'sortField', "nonsense'; DROP TABLE tickets;--");
        $this->setProp($query, 'customFields', []);

        $this->assertSame('t.ticket_id', $this->invoke($query, 'resolveSortField'));
    }

    // ---- buildFiltersSql() ----

    public function testNoFiltersProduceNoSql(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', []);
        $this->setProp($query, 'customFields', []);

        $this->assertSame('', $this->invoke($query, 'buildFiltersSql'));
    }

    public function testUnmappedFieldsAreIgnored(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', ["evil') OR 1=1 --" => ['condition' => '', 'values' => ['x']]]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame('', $this->invoke($query, 'buildFiltersSql'));
    }

    public function testInClauseForAWhitelistedField(): void
    {
        $query = $this->query();
        $condition = '';
        $this->setProp($query, 'filters', ['status' => ['condition' => $condition, 'values' => ['1', '2']]]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame(
            "AND s.name {$condition} IN (:status_0,:status_1)",
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    public function testNegatedInClauseForAWhitelistedField(): void
    {
        $query = $this->query();
        $condition = 'NOT';
        $this->setProp($query, 'filters', ['status' => ['condition' => $condition, 'values' => ['1']]]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame(
            "AND s.name {$condition} IN (:status_0)",
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    public function testLikeClauseForASummaryFilter(): void
    {
        $query = $this->query();
        $condition = '';
        $this->setProp($query, 'filters', ['summary' => ['condition' => $condition, 'values' => ['bug']]]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame(
            "AND (t.summary {$condition} LIKE :summary_0)",
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    public function testFullTextSearchMatchesSummaryAndTicketId(): void
    {
        $query = $this->query();
        $condition = '';
        $this->setProp($query, 'filters', ['q' => ['condition' => $condition, 'values' => ['bug']]]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame(
            "AND (t.summary {$condition} LIKE :q_0 OR t.ticket_id {$condition} LIKE :q_0)",
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    public function testCustomFieldFilterUsesItsIndexedColumn(): void
    {
        $query = $this->query();
        $condition = '';
        $this->setProp($query, 'filters', ['browser' => ['condition' => $condition, 'values' => ['Firefox']]]);
        $this->setProp($query, 'customFields', [$this->customField(['slug' => 'browser'])]);

        $this->assertSame(
            "AND (cf_0.value {$condition} LIKE :browser_0)",
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    public function testMultipleFiltersAreJoinedWithAnd(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', [
            'status' => ['condition' => '', 'values' => ['1']],
            'summary' => ['condition' => '', 'values' => ['bug']],
        ]);
        $this->setProp($query, 'customFields', []);

        $this->assertSame(
            'AND s.name  IN (:status_0) AND (t.summary  LIKE :summary_0)',
            $this->invoke($query, 'buildFiltersSql')
        );
    }

    // ---- getValueParams() ----

    public function testWildcardFieldsAreWrappedForLike(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', ['summary' => ['condition' => '', 'values' => ['foo*bar']]]);
        $this->setProp($query, 'customFieldSlugs', []);

        $this->assertSame([':summary_0' => '%foo%bar%'], $this->invoke($query, 'getValueParams'));
    }

    public function testExactMatchFieldsAreNotWrapped(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', ['status' => ['condition' => '', 'values' => ['1', '2']]]);
        $this->setProp($query, 'customFieldSlugs', []);

        $this->assertSame([':status_0' => '1', ':status_1' => '2'], $this->invoke($query, 'getValueParams'));
    }

    public function testCustomFieldValuesAreWrappedForLike(): void
    {
        $query = $this->query();
        $this->setProp($query, 'filters', ['browser' => ['condition' => '', 'values' => ['Firefox']]]);
        $this->setProp($query, 'customFieldSlugs', ['browser']);

        $this->assertSame([':browser_0' => '%Firefox%'], $this->invoke($query, 'getValueParams'));
    }
}
